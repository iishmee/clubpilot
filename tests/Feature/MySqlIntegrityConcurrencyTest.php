<?php

namespace Tests\Feature;

use App\Models\AgendaSession;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Speaker;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\RegistrationService;
use Closure;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Throwable;

class MySqlIntegrityConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (env('MYSQL_CONCURRENCY_TEST') !== '1' || DB::connection()->getDriverName() !== 'mysql' || ! extension_loaded('pcntl')
            || ! str_ends_with((string) DB::connection()->getDatabaseName(), '_test')) {
            $this->markTestSkipped('Requires explicit opt-in, pcntl and a dedicated MySQL database ending in _test.');
        }
        Artisan::call('migrate', ['--force' => true]);
    }

    private function event(User $owner): Event
    {
        return Event::factory()->create(['organizer_id' => $owner->id, 'title' => 'Concurrent booking test', 'club_name' => 'Test Club',
            'proposal_status' => 'approved', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(3), 'registration_capacity' => 1]);
    }

    /** Hold the shared parent row while a second real connection attempts the competing operation. */
    private function compete(Closure $lock, Closure $parentOperation, Closure $childOperation): string
    {
        $sockets = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $this->assertIsArray($sockets);
        $connection = config('database.default');
        $pid = pcntl_fork();
        $this->assertNotSame(-1, $pid);
        if ($pid === 0) {
            fclose($sockets[0]);
            config(['database.connections.concurrent_child' => config('database.connections.'.$connection)]);
            DB::purge('concurrent_child');
            DB::setDefaultConnection('concurrent_child');
            fwrite($sockets[1], "ready\n");
            fgets($sockets[1]);
            try {
                $result = $childOperation();
                fwrite($sockets[1], $result."\n");
                exit(0);
            } catch (ValidationException) {
                fwrite($sockets[1], "conflict\n");
                exit(0);
            } catch (Throwable $exception) {
                fwrite($sockets[1], 'error:'.$exception::class."\n");
                exit(1);
            }
        }
        fclose($sockets[1]);
        stream_set_timeout($sockets[0], 15);
        $status = 0;
        try {
            $this->assertSame("ready\n", fgets($sockets[0]));
            DB::transaction(function () use ($lock, $parentOperation, $sockets): void {
                $lock();
                fwrite($sockets[0], "go\n");
                usleep(250000);
                $parentOperation();
            });
            $result = trim((string) fgets($sockets[0]));
        } finally {
            fclose($sockets[0]);
            pcntl_waitpid($pid, $status);
        }
        $this->assertSame(0, pcntl_wexitstatus($status));

        return $result;
    }

    public function test_same_speaker_cannot_be_booked_concurrently_across_events(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $first = $this->event($owner);
        $second = $this->event($owner);
        $speaker = Speaker::factory()->create(['name' => 'Test speaker']);
        $data = ['title' => 'Session', 'room' => 'A', 'speaker_id' => $speaker->id, 'starts_at' => now()->addDay()->addHour()->toDateTimeString(), 'ends_at' => now()->addDay()->addHours(2)->toDateTimeString()];
        $result = $this->compete(
            fn () => Speaker::query()->lockForUpdate()->findOrFail($speaker->id),
            fn () => app(AgendaService::class)->schedule($first, $owner, $data),
            function () use ($second, $owner, $data): string {
                app(AgendaService::class)->schedule($second, $owner, $data);

                return 'booked';
            },
        );
        $this->assertSame('conflict', $result);
        $this->assertSame(1, AgendaSession::query()->where('speaker_id', $speaker->id)->count());
    }

    public function test_simultaneous_last_seat_registrations_confirm_one_and_waitlist_one(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->event($owner);
        $first = User::factory()->create(['role' => 'member']);
        $second = User::factory()->create(['role' => 'member']);
        $result = $this->compete(
            fn () => Event::query()->lockForUpdate()->findOrFail($event->id),
            fn () => app(RegistrationService::class)->register($event, $first),
            fn () => app(RegistrationService::class)->register($event, $second)->status,
        );
        $this->assertSame('waitlisted', $result);
        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->where('status', 'confirmed')->count());
        $this->assertSame(1, Registration::query()->where('event_id', $event->id)->where('status', 'waitlisted')->count());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_organizer_posts_and_only_the_chosen_audience_is_notified(): void
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $otherOrganizer = User::factory()->create(['role' => 'organizer']);
        $member = User::factory()->create(['role' => 'member']);

        $this->actingAs($organizer)->post(route('announcements.store'), [
            'title' => 'Workshop moved',
            'body' => 'New room: B12.',
            'audience' => 'members',
        ])->assertRedirect();

        $announcement = Announcement::query()->firstOrFail();
        $this->assertSame($organizer->id, $announcement->author_id);
        $this->assertDatabaseHas('notifications', ['user_id' => $member->id, 'announcement_id' => $announcement->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $otherOrganizer->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $organizer->id]);
    }

    public function test_members_cannot_post_and_opening_an_announcement_marks_it_read(): void
    {
        $member = User::factory()->create(['role' => 'member']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($member)->get(route('announcements.create'))->assertForbidden();
        $this->actingAs($member)->post(route('announcements.store'), [
            'title' => 'x', 'body' => 'y', 'audience' => 'all',
        ])->assertForbidden();

        $announcement = Announcement::query()->create([
            'author_id' => $admin->id, 'title' => 'Hello', 'body' => 'World', 'audience' => 'all',
        ]);
        Notification::query()->create([
            'user_id' => $member->id, 'announcement_id' => $announcement->id, 'message' => 'New announcement: Hello',
        ]);

        $this->actingAs($member)->get(route('announcements.show', $announcement))->assertOk()->assertSee('World');
        $this->assertNotNull(Notification::query()->where('user_id', $member->id)->firstOrFail()->read_at);
    }

    public function test_audience_restricted_announcements_are_hidden_from_other_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);
        $announcement = Announcement::query()->create([
            'author_id' => $admin->id, 'title' => 'Staff only', 'body' => 'Private', 'audience' => 'organizers',
        ]);

        $this->actingAs($member)->get(route('announcements.show', $announcement))->assertForbidden();
        $this->actingAs($member)->get(route('announcements.index'))->assertOk()->assertDontSee('Staff only');
    }

    public function test_only_the_author_or_an_admin_can_delete_and_notifications_go_with_it(): void
    {
        $author = User::factory()->create(['role' => 'organizer']);
        $other = User::factory()->create(['role' => 'organizer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $member = User::factory()->create(['role' => 'member']);

        $first = Announcement::query()->create([
            'author_id' => $author->id, 'title' => 'One', 'body' => 'Body', 'audience' => 'all',
        ]);
        Notification::query()->create(['user_id' => $member->id, 'announcement_id' => $first->id, 'message' => 'New announcement: One']);

        $this->actingAs($other)->delete(route('announcements.destroy', $first))->assertForbidden();
        $this->actingAs($author)->delete(route('announcements.destroy', $first))->assertRedirect(route('announcements.index'));
        $this->assertDatabaseMissing('announcements', ['id' => $first->id]);
        $this->assertDatabaseCount('notifications', 0);

        $second = Announcement::query()->create([
            'author_id' => $author->id, 'title' => 'Two', 'body' => 'Body', 'audience' => 'all',
        ]);
        $this->actingAs($admin)->delete(route('announcements.destroy', $second))->assertRedirect(route('announcements.index'));
        $this->assertDatabaseMissing('announcements', ['id' => $second->id]);
    }
}
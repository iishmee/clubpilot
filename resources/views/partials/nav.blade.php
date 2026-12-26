<nav class="navbar navbar-expand-lg bg-body-tertiary">

    <div class="container">

        <a class="navbar-brand" href="/">

            ClubPilot

        </a>

        <button class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#clubPilotNavbar"
                aria-controls="clubPilotNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>

        </button>

        <div class="collapse navbar-collapse"
             id="clubPilotNavbar">

            <ul class="navbar-nav ms-auto">

                @auth

                    <li class="nav-item">

                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"
                           href="{{ route('dashboard') }}">

                            Dashboard

                        </a>

                    </li>

                    @if(auth()->user()->isUniversityAdmin())

                        <li class="nav-item">

                            <a class="nav-link {{ request()->routeIs('club-positions.*') ? 'active' : '' }}"
                               href="{{ route('club-positions.index') }}">

                                Manage Club Positions

                            </a>

                        </li>

                        <li class="nav-item">

                            <a class="nav-link {{ request()->routeIs('elections.*') ? 'active' : '' }}"
                               href="{{ route('elections.index') }}">

                                Manage Elections

                            </a>

                        </li>

                        <li class="nav-item">

                            <a class="nav-link {{ request()->routeIs('dues.*') ? 'active' : '' }}"
                               href="{{ route('dues.index') }}">

                                Dues Management

                            </a>

                        </li>

                    @else

                        <li class="nav-item">

                            <a class="nav-link {{ request()->routeIs('elections.*') ? 'active' : '' }}"
                               href="{{ route('elections.index') }}">

                                Club Elections

                            </a>

                        </li>

                        <li class="nav-item">

                            <a class="nav-link {{ request()->routeIs('dues.*') ? 'active' : '' }}"
                               href="{{ route('dues.index') }}">

                                My Club Dues

                            </a>

                        </li>

                    @endif

                    <li class="nav-item">

                        <form action="{{ route('logout') }}"
                              method="POST">

                            @csrf

                            <button type="submit"
                                    class="nav-link border-0 bg-transparent">

                                Logout

                            </button>

                        </form>

                    </li>

                @endauth

            </ul>

        </div>

    </div>

</nav>

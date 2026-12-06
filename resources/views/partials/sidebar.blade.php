<nav class="sidebar sidebar-offcanvas mt-0" id="sidebar">
    <!-- User Profile Section -->
    <div class="sidebar-profile text-center p-3">
        @if (auth()->user()->profile_pic)
            <img src="{{ 'data:image/jpeg;base64,' . auth()->user()->profile_pic }}" alt="Profile Picture"
                class="rounded-circle shadow" style="width: 80px; height: 80px; object-fit: cover;">
        @else
            <i class="bi bi-person-circle" style="font-size: 3rem; color: #fff;"></i>
        @endif

        <div class="sidebar-profile-info mt-2">
            <span class="sidebar-profile-name truncate-text">{{ auth()->user()->name }}</span>
            <span class="sidebar-profile-email truncate-text">
                <small>{{ auth()->user()->email }}</small>
            </span>
        </div>
    </div>

    <ul class="nav">

        <!-- Dashboard Section -->
        <li class="nav-item">
            <a class="nav-link {{ Route::is('user.dashboard') ? 'active' : '' }}" href="{{ route('user.dashboard') }}">
                <i class="mdi mdi-view-dashboard menu-icon"></i>
                <span class="menu-title">Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a class="nav-link {{ Route::is('user.wallet') ? 'active' : '' }}" href="{{ route('user.wallet') }}">
                <i class="mdi mdi-wallet menu-icon"></i>
                <span class="menu-title">Fund Wallet</span>
            </a>
        </li>

        @unless(isset($hiddenServiceLinks['delinking-email-retrieval']))
            <li class="nav-item">
                <a class="nav-link {{ request()->is('user/services/delinking-email-retrieval') ? 'active' : '' }}"
                    href="{{ route('user.manual-services.index', 'delinking-email-retrieval') }}">
                    <i class="mdi mdi-file-document menu-icon"></i>
                    <span class="menu-title">Delinking and Email Retrieval</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['nin-modification']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.nin-modification*') ? 'active' : '' }}" href="{{ route('user.nin-modification') }}">
                    <i class="mdi mdi-account-edit menu-icon"></i><span class="menu-title">NIN Modification</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['instant-ipe.index']))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('user.instant-ipe.*') ? 'active' : '' }}"
                    href="{{ route('user.instant-ipe.index') }}">
                    <i class="mdi mdi-lightning-bolt menu-icon"></i>
                    <span class="menu-title">Instant IPE</span>
                </a>
            </li>
        @endunless
        @unless(isset($hiddenServiceLinks['special-ipe']))
            <li class="nav-item"><a class="nav-link {{ request()->is('user/services/special-ipe') ? 'active' : '' }}" href="{{ route('user.manual-services.index', 'special-ipe') }}"><i class="mdi mdi-file-document menu-icon"></i><span class="menu-title">Special IPE</span></a></li>
        @endunless
        @unless(isset($hiddenServiceLinks['verify-bvn-by-phone']))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('user.verify-bvn-by-phone') ? 'active' : '' }}"
                    href="{{ route('user.verify-bvn-by-phone') }}">
                    <i class="mdi mdi-phone-check menu-icon"></i>
                    <span class="menu-title">Verify BVN by Phone</span>
                </a>
            </li>
        @endunless
        @unless(isset($hiddenServiceLinks['bvn-retrieval-phone']))
            <li class="nav-item"><a class="nav-link {{ request()->is('user/services/bvn-retrieval-phone') ? 'active' : '' }}" href="{{ route('user.manual-services.index', 'bvn-retrieval-phone') }}"><i class="mdi mdi-file-document menu-icon"></i><span class="menu-title">BVN Retrieval by phone</span></a></li>
        @endunless
        @unless(isset($hiddenServiceLinks['npc-registration']))
            <li class="nav-item"><a class="nav-link {{ request()->is('user/services/npc-registration') ? 'active' : '' }}" href="{{ route('user.manual-services.index', 'npc-registration') }}"><i class="mdi mdi-file-document menu-icon"></i><span class="menu-title">NPC Registration</span></a></li>
        @endunless
        @unless(isset($hiddenServiceLinks['nin-enrollment']))
            <li class="nav-item"><a class="nav-link {{ request()->is('user/services/nin-enrollment') ? 'active' : '' }}" href="{{ route('user.manual-services.index', 'nin-enrollment') }}"><i class="mdi mdi-file-document menu-icon"></i><span class="menu-title">NIN Enrollment</span></a></li>
        @endunless

        <!-- Verification Section -->
        @unless(isset($hiddenServiceLinks['verify-nin']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.verify-nin') ? 'active' : '' }}"
                    href="{{ route('user.verify-nin') }}">
                    <i class="mdi mdi-fingerprint menu-icon"></i>
                    <span class="menu-title">Verify NIN</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['verify-bvn']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.verify-bvn') ? 'active' : '' }}"
                    href="{{ route('user.verify-bvn') }}">
                    <i class="mdi mdi-fingerprint menu-icon"></i>
                    <span class="menu-title">Verify BVN</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['verify-bvn-2']))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('user.verify-bvn-2') ? 'active' : '' }}"
                    href="{{ route('user.verify-bvn-2') }}">
                    <i class="mdi mdi-fingerprint menu-icon"></i>
                    <span class="menu-title">Verify BVN 2</span>
                </a>
            </li>
        @endunless

        {{-- <li class="nav-item">
            <a class="nav-link {{ Route::is('user.nin.delink') ? 'active' : '' }}"
                href="{{ route('user.nin.delink') }}">
                <i class="mdi mdi-link-off menu-icon"></i>
                <span class="menu-title">NIN Delink</span>
            </a>
        </li> --}}

        {{-- <li class="nav-item">
            <a class="nav-link {{ Route::is('user.bvn-phone-search') ? 'active' : '' }}"
                href="{{ route('user.bvn-phone-search') }}">
                <i class="mdi mdi-magnify menu-icon"></i>
                <span class="menu-title">BVN Search</span>
            </a>
        </li> --}}
        @unless(isset($hiddenServiceLinks['ipe']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.ipe') ? 'active' : '' }}" href="{{ route('user.ipe') }}">
                    <i class="mdi mdi-sync menu-icon"></i>
                    <span class="menu-title">IPE Clearance</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['nin-validation']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.nin-validation') ? 'active' : '' }}"
                    href="{{ route('user.nin-validation') }}">
                    <i class="mdi mdi-sync menu-icon"></i>
                    <span class="menu-title">NIN Validation</span>
                </a>
            </li>
        @endunless

        {{-- <li class="nav-item">
            <a class="nav-link {{ Route::is('user.nin-validation') ? 'active' : '' }}"
                href="{{ route('user.nin-validation') }}">
                <i class="mdi mdi-sync menu-icon"></i>
                <span class="menu-title">NIN Validation</span>
            </a>
        </li> --}}

        @unless(isset($hiddenServiceLinks['verify-nin-phone']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.verify-nin-phone') ? 'active' : '' }}"
                    href="{{ route('user.verify-nin-phone') }}">
                    <i class="mdi mdi-phone menu-icon"></i>
                    <span class="menu-title">Verify NIN PHONE</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['verify-demo']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.verify-demo') ? 'active' : '' }}"
                    href="{{ route('user.verify-demo') }}">
                    <i class="mdi mdi-account-group menu-icon"></i>
                    <span class="menu-title">NIN Demographic</span>
                </a>
            </li>
        @endunless

        @unless(isset($hiddenServiceLinks['personalize-nin']))
            <li class="nav-item">
                <a class="nav-link {{ Route::is('user.personalize-nin') ? 'active' : '' }}"
                    href="{{ route('user.personalize-nin') }}">
                    <i class="mdi mdi-magnify menu-icon"></i>
                    <span class="menu-title">NIN Personalize</span>
                </a>
            </li>
        @endunless

        <li class="nav-item">
            <a class="nav-link" href="{{ route('user.support') }}">
                <i class="mdi mdi-lifebuoy menu-icon"></i>
                <span class="menu-title">Support</span>
            </a>
        </li>
        <!-- Logout Section -->
        <li class="nav-item">
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <a class="nav-link d-flex align-items-center" style="margin-left:14px;" href="#"
                    onclick="event.preventDefault(); this.closest('form').submit();">
                    <i class="mdi mdi-logout menu-icon"></i>
                    <span class="menu-title">Logout</span>
                </a>
            </form>
        </li>
    </ul>
</nav>

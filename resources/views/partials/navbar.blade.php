@php
    $adminArea = request()->routeIs('admin.*');
    $logoUrl = $settings?->logoUrl();
@endphp
<nav class="navbar col-lg-12 col-12 p-0 fixed-top d-flex flex-row">
    <div class="navbar-menu-wrapper d-flex align-items-stretch justify-content-between">
        <ul class="navbar-nav me-lg-2 d-none d-lg-flex">
            <li class="nav-item nav-toggler-item">
                <button class="navbar-toggler align-self-center" type="button" data-bs-toggle="minimize" aria-label="Toggle sidebar">
                    <span class="mdi mdi-menu" aria-hidden="true"></span>
                </button>
            </li>
            <li class="nav-item nav-search d-none d-lg-flex">
                <div class="input-group">
                    <div class="input-group-prepend">
                        <span class="input-group-text" id="search">
                            <i class="mdi mdi-magnify"></i>
                        </span>
                    </div>
                    <input type="text" class="form-control" placeholder="search" aria-label="search"
                        aria-describedby="search">
                </div>
            </li>
        </ul>
        <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-center">
            <a class="navbar-brand brand-logo fw-bold" href="{{ route($adminArea ? 'admin.dashboard' : 'user.dashboard') }}">
                @if ($logoUrl)
                    <img class="site-brand-image" src="{{ $logoUrl }}" alt="{{ config('app.name') }}">
                @else
                    {{ config('app.name') }}
                @endif
            </a>

            <a class="navbar-brand brand-logo-mini fw-bold" href="{{ route($adminArea ? 'admin.dashboard' : 'user.dashboard') }}" aria-label="{{ config('app.name') }}">
                @if ($logoUrl)
                    <img class="site-brand-image site-brand-image-mini" src="{{ $logoUrl }}" alt="">
                @else
                    {{ mb_substr(config('app.name'), 0, 1) }}
                @endif
            </a>
        </div>
        <ul class="navbar-nav navbar-nav-right">

            <li class="nav-item nav-profile dropdown">
                <a class="nav-link d-block d-sm-none" href="#" data-bs-toggle="dropdown" id="profileDropdownSm">
                    @if (auth()->user()->profile_pic)
                        <img src="{{ 'data:image/;base64,' . auth()->user()->profile_pic }}" class="rounded-circle me-1"
                            alt="Profile Image" style="width: 32px; height: 32px; object-fit: cover;" />
                    @else
                        <i class="bi bi-person-circle" style="font-size: 2rem; color: #fff;"></i>
                    @endif
                    <span class="nav-profile-name">{{ auth()->user()->name }}</span>
                </a>
            </li>
            <li class="nav-item nav-settings d-none d-lg-flex">
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <a class="nav-link" href="#" onclick="event.preventDefault(); this.closest('form').submit();">
                        <i class="mdi mdi-logout text-primary" title="Log out"></i>
                    </a>
                </form>
            </li>
            <li class="nav-item nav-toggler-item-right d-lg-none">
                <button class="navbar-toggler align-self-center" type="button" data-bs-toggle="offcanvas" aria-label="Toggle sidebar">
                    <span class="mdi mdi-menu" aria-hidden="true"></span>
                </button>
            </li>
        </ul>
    </div>

</nav>

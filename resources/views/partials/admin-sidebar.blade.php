<nav class="sidebar sidebar-offcanvas mt-0" id="sidebar" aria-label="Admin navigation">
    @php
        $links = [
            ['Overview', 'admin.dashboard', 'admin.dashboard', 'mdi-view-dashboard'],
            ['Users', 'admin.users.index', 'admin.user*', 'mdi-account-multiple'],
            ['Service Requests', 'admin.manual-services.index', 'admin.manual-services.*', 'mdi-file-document'],
            ['NIN Modifications', 'admin.nin-modifications.index', 'admin.nin-modifications.*', 'mdi-account-edit'],
            ['NIN Validation', 'admin.nin.services.list', 'admin.nin.services.*', 'mdi-fingerprint'],
            ['BVN Services', 'admin.bvn.services.list', 'admin.bvn.services.*', 'mdi-card-account-details'],
            ['IPE Clearance', 'admin.ipe.index', 'admin.ipe.*', 'mdi-sync'],
            ['Manual Funding', 'admin.manual-funding.index', 'admin.manual-funding.*', 'mdi-wallet-outline'],
            ['Credit User', 'admin.wallet-adjustments.credit', 'admin.wallet-adjustments.credit', 'mdi-plus-circle-outline'],
            ['Debit User', 'admin.wallet-adjustments.debit', 'admin.wallet-adjustments.debit', 'mdi-minus-circle-outline'],
            ['All Transactions', 'admin.transactions', 'admin.transactions', 'mdi-receipt-text-outline'],
            ['Site Settings', 'admin.site-settings.edit', 'admin.site-settings.*', 'mdi-cog'],
        ];

        if (auth()->user()->role === 'super_admin') {
            $links[] = ['Service Settings', 'admin.services.index', 'admin.services.*', 'mdi-pencil'];
        }
    @endphp

    <ul class="nav">
        @foreach ($links as [$label, $routeName, $activePattern, $icon])
            <li class="nav-item">
                <a href="{{ route($routeName) }}" @class(['nav-link', 'active' => request()->routeIs($activePattern)])>
                    <i class="mdi {{ $icon }} menu-icon" aria-hidden="true"></i>
                    <span class="menu-title">{{ $label }}</span>
                </a>
            </li>
        @endforeach
        <li class="nav-item">
            <a href="{{ route('user.dashboard') }}" class="nav-link">
                <i class="mdi mdi-arrow-left menu-icon" aria-hidden="true"></i>
                <span class="menu-title">User Dashboard</span>
            </a>
        </li>
    </ul>
</nav>

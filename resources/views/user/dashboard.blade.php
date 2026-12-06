@extends('layouts.dashboard')

@section('title', 'Dashboard')
@push('styles')

<style>
    .service-card {
        border-radius: 16px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
    }
    .service-icon img {
border-radius: 8px;
}

    .service-card {
border-radius: 20px; /* Almost circular */
}


    .service-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
    }

    .service-icon img {
        max-width: 40px;
        max-height: 40px;
        object-fit: contain;
        transition: transform 0.3s ease;
        filter: grayscale(20%);
    }

    .service-card:hover .service-icon img {
        transform: scale(1.1);
        filter: none;
    }

    h6 {
        font-size: 0.95rem;
    }

    @media (max-width: 576px) {
        .service-icon img {
            max-width: 34px;
            max-height: 34px;
        }

        h6 {
            font-size: 0.85rem;
        }
    }
</style>
    <style>
        /* Default style (for larger screens) */
        .price {
            font-size: 2rem;
            /* Default font size for larger screens */
            white-space: normal;
            /* Allow wrapping on larger screens */
            overflow: visible;
            /* Allow content to overflow if necessary */
            text-overflow: unset;
            /* Reset ellipsis */
            line-height: 1.2;
            /* Standard line height */
        }

        /* Style for smaller screens (e.g., mobile or tablet) */
        @media (max-width: 767px) {
            .price {
                font-size: 1.2rem;
                /* Adjust font size for smaller screens */
                white-space: nowrap;
                /* Prevent text from wrapping */
                overflow: hidden;
                /* Hide overflow */
                text-overflow: ellipsis;
                /* Show ellipsis if text overflows */
            }
        }

        /* General Styles for Service Cards */
        .service-card-body {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .icon-box {
            margin-bottom: 1.5rem;
        }

        .icon-box-media {
            display: flex;
            justify-content: center;
            align-items: center;
            background-color: #5e2572;
            border-radius: 50%;
            width: 70px;
            height: 70px;
        }

        .icon-box-title {
            font-weight: bolder;
            font-size: 1rem;
            color: #333;
        }

        /* Responsive Layout */
        @media (max-width: 768px) {
            .icon-box-media {
                width: 60px;
                height: 60px;
            }

            .icon-box-title {
                font-size: 1rem;
            }
        }

        /* Ensures 2 items per row on mobile (smaller than 576px) */
        @media (max-width: 576px) {
            .col-6 {
                flex: 0 0 50%;
                max-width: 50%;
            }

            .icon-box-media {
                width: 50px;
                height: 50px;
            }

            .icon-box-title {
                font-size: 0.9rem;
            }
        }

        /* Custom CSS for icon box */
        .icon-box-media {
            transition: transform 0.3s ease;
        }

        .icon-box-media:hover {
            transform: scale(1.1);
        }

        /* Custom CSS for cards */
        .card {
            transition: box-shadow 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .copy-btn-wrap .btn {
            padding: 4px 12px;
            font-size: 14px;
            font-weight: 500;
            color: #fff;
            background-color: #007bff;
            /* Bootstrap primary blue */
            border: none;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }

        .copy-btn-wrap .btn:hover {
            background-color: #0056b3;
            /* Darker blue on hover */
        }
    </style>
@endpush
@section('content')
    <div class="row">
        <div class="mb-3 mt-1 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h4 class="mb-1">Welcome back, {{ auth()->user()->name ?? 'User' }} 👋</h4>
                <p class="mb-0">Here’s a quick look at your dashboard.</p>
            </div>
            @if (auth()->user()->role === 'super_admin')
                <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">Open Admin Dashboard</a>
            @endif
        </div>
        @if ($kycPending)
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                We're excited to have you on board! However, we need to verify your identity before activating your
                account.<br>
            </div>
        @endif
        @include('common.message')
        <div class="col-lg-12 grid-margin d-flex flex-column">
            <x-dashboard.wallet-balance :balance="auth()->user()->wallet?->balance ?? 0" />
            <div class="row">


                <div class="col-12">
                    <div class="container py-5">
                        <h4 class="fw-light mb-5 text-center">Our Services</h4>
                        <div class="row g-4 justify-content-center">

                            @php
                                $services = [
                                    ['key' => 'verify-nin', 'title' => 'Verify NIN', 'route' => route('user.verify-nin'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'verify-nin-phone', 'title' => 'Verify NIN Phone', 'route' => route('user.verify-nin-phone'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'personalize-nin', 'title' => 'Personalize', 'route' => route('user.personalize-nin'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'verify-bvn', 'title' => 'Verify BVN', 'route' => route('user.verify-bvn'), 'img' => 'bvn.png', 'bg' => '#fff'],
                                    ['key' => 'verify-bvn-by-phone', 'title' => 'Verify BVN by Phone', 'route' => route('user.verify-bvn-by-phone'), 'img' => 'bvn.png', 'bg' => '#fff'],
                                    ['key' => 'verify-nin-2', 'title' => 'Verify NIN 2', 'route' => route('user.verify-nin-2'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'verify-nin-phone-2', 'title' => 'Verify NIN Phone 2', 'route' => route('user.verify-nin-phone-2'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'verify-bvn-2', 'title' => 'Verify BVN 2', 'route' => route('user.verify-bvn-2'), 'img' => 'bvn.png', 'bg' => '#fff'],
                                    ['key' => 'instant-ipe.index', 'title' => 'Instant IPE', 'route' => route('user.instant-ipe.index'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'special-ipe', 'title' => 'Special IPE', 'route' => route('user.manual-services.index', 'special-ipe'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'bvn-retrieval-phone', 'title' => 'BVN Retrieval by phone', 'route' => route('user.manual-services.index', 'bvn-retrieval-phone'), 'img' => 'bvn.png', 'bg' => '#fff'],
                                    ['key' => 'npc-registration', 'title' => 'NPC Registration', 'route' => route('user.manual-services.index', 'npc-registration'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'nin-enrollment', 'title' => 'NIN Enrollment', 'route' => route('user.manual-services.index', 'nin-enrollment'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'delinking-email-retrieval', 'title' => 'Delinking and Email Retrieval', 'route' => route('user.manual-services.index', 'delinking-email-retrieval'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'nin-modification', 'title' => 'NIN MODIFICATION', 'route' => route('user.nin-modification'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'verify-demo', 'title' => 'Verify NIN Demographic', 'route' => route('user.verify-demo'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'ipe', 'title' => 'IPE Clearance', 'route' => route('user.ipe'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                    ['key' => 'nin-validation', 'title' => 'NIN Validation', 'route' => route('user.nin-validation'), 'img' => 'nimc.png', 'bg' => '#fff'],
                                ];
                            @endphp

                            @foreach($services as $service)
                                @continue(isset($hiddenServiceLinks[$service['key']]))
                                <div class="col-6 col-md-4 col-lg-3">
                                    <a href="{{ $service['route'] }}" class="text-decoration-none">
                                        <div class="card service-card text-center h-100 border-0" style="background-color: {{ $service['bg'] }};">
                                            <div class="card-body d-flex flex-column align-items-center justify-content-center p-4">
                                                <div class="service-icon mb-3">
                                                    <img src="{{ asset('assets/images/' . $service['img']) }}" alt="Icon">
                                                </div>
                                                <h6 class="fw-semibold text-dark mb-0 text-wrap">{{ $service['title'] }}</h6>
                                            </div>
                                        </div>
                                    </a>
                                </div>
                            @endforeach

                        </div>
                    </div>
                </div>

                <!-- Right side column for transaction table -->
                <div class="col-lg-12 stretch-card mt-">
                    <div class="container py-3" style="max-width: 100%">
                        <h4 class="fw-light mb-4 text-center">Recent Transactions</h4>
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="table-responsive">
                                    @php
                                        $transactions = auth()->user()->transactions()->latest()->paginate(10);
                                        $serialNumber =
                                            ($transactions->currentPage() - 1) * $transactions->perPage() + 1;
                                    @endphp

                                    @forelse ($transactions as $data)
                                        @if ($loop->first)
                                            <table class="table text-nowrap" style="background: #fafafc !important;">
                                                <thead>
                                                    <tr class="table-primary">
                                                        <th width="5%">ID</th>
                                                        <th>Reference No.</th>
                                                        <th>Service Type</th>
                                                        <th>Description</th>
                                                        <th>Amount</th>
                                                        <th class="text-center">Status</th>
                                                        <th class="text-center">Receipt</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                        @endif

                                        <tr>
                                            <td>{{ $serialNumber++ }}</td>
                                            <td>
                                                <a target="_blank"
                                                    href="{{ route('user.reciept', $data->referenceId) }}">
                                                    {{ strtoupper($data->referenceId) }}
                                                </a>
                                            </td>
                                            <td>{{ $data->service_type }}</td>
                                            <td>{{ $data->service_description }}</td>
                                            <td>&#8358;{{ number_format($data->amount, 2) }}</td>
                                            <td class="text-center">
                                                <span
                                                    class="badge
                                                    {{ $data->status == 'Approved' ? 'bg-success' : ($data->status == 'Rejected' ? 'bg-danger' : 'bg-warning') }}">
                                                    {{ strtoupper($data->status) }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a target="_blank" href="{{ route('user.reciept', $data->referenceId) }}"
                                                    class="btn btn-outline-primary btn-sm">
                                                    <i class="bi bi-download"></i> Download
                                                </a>
                                            </td>
                                        </tr>

                                        @if ($loop->last)
                                            </tbody>
                                            </table>

                                            <div class="d-flex justify-content-center mt-3">
                                                {{ $transactions->appends(request()->query())->links('vendor.pagination.bootstrap-5') }}
                                            </div>
                                        @endif
                                    @empty
                                        <div class="text-center">
                                            <p class="fw-semibold fs-15 mt-2">No Transaction Available!</p>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @if ($kycPending)
                <div class="modal fade" id="kycModal" tabindex="-1" aria-labelledby="kycModal" data-bs-keyboard="true"
                    data-bs-backdrop="static" data-bs-keyboard="false">

                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h6 class="modal-title" id="staticBackdropLabel2">Verify Account
                                </h6>
                            </div>
                            <div class="modal-body">
                                Your identity verification is pending.
                            </div>

                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if (session('error'))
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif
                            <div class="d-flex justify-content-center align-items-center">
                                <div class="col-md-6 col-lg-6">
                                    <form method="POST" action="{{ route('user.verify-user') }}" class="text-center mb-3">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">Generate Virtual Accounts</button>
                                    </form>

                                    <form method="POST" action="{{ route('logout') }}" class="text-center mb-3">
                                        @csrf
                                        <button type="submit" class="btn btn-danger">
                                            <i class="las la-sign-out-alt"></i> Logout
                                        </button>
                                    </form>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            @endif

            <div class="modal fade" id="walletModal" tabindex="-1" aria-labelledby="walletModalLabel"
                aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="walletModalLabel">Fund Wallet</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @include('partials.wallet-funding-notice')
                            <small class="fw-semibold">Fund your wallet instantly by depositing
                                into the virtual account number</small>
                            @include('partials.manual-funding-upload')
                            <ul class="list-unstyled virtual-account-list mt-3 mb-0">
                                @if (auth()->user()->virtualAccount != null)
                                    @foreach (auth()->user()->virtualAccount as $data)
                                        <li class="account-item mb-3 p-2">
                                            <div class="d-flex align-items-start">
                                                <div class="bank-logo me-3">
                                                    <img width="80px" height="80px" style="object-fit: contain;"
                                                        src="{{ asset('assets/images/' . strtolower($data->bankName) . '.png') }}"
                                                        alt="{{ $data->bankName }} logo">
                                                </div>
                                                <div class="flex-fill">
                                                    <p class="account-name mb-1">{{ $data->accountName }}</p>
                                                    <span class="account-number d-block">{{ $data->accountNo }}</span>
                                                    <small class="bank-name text-muted">{{ $data->bankName }}</small>
                                                </div>
                                                <div class="copy-btn-wrap ms-auto">
                                                    <button class="btn btn-outline-secondary btn-sm copy-account-number"
                                                        data-account="{{ $data->accountNo }}">
                                                        Copy
                                                    </button>
                                                </div>
                                            </div>
                                        </li>
                                    @endforeach
                                @endif
                            </ul>

                            <hr>
                            <center>
                                <a style="text-decoration:none" class="mb-2" href="{{ route('user.support') }}">
                                    <small class="fw-semibol text-danger">If your funds is not
                                        received within 30mins.
                                        Please Contact Support
                                        <i class="mdi mdi-headphones mdi-12px" style="font-size:24px"></i>
                                    </small> </a>

                                <a style="text-decoration:none" href="{{ route('user.wallet') }}">
                                    <h4 class="fw-semibol text-danger">Go to wallet
                                        <i class="mdi mdi-wallet-outline mdi-36px" style="font-size:24px"></i>
                                    </h4>
                                </a>

                                @if (!auth()->user()->vwallet_is_created)
                                    <form method="POST" action="{{ route('user.verify-user') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-link">Generate Virtual Accounts</button>
                                    </form>
                                @endif
                            </center>

                        </div>
                    </div>
                </div>
            </div>
        @endsection
        @push('scripts')
            <script>
                @if ($kycPending)
                    const kycModal = new bootstrap.Modal(document.getElementById('kycModal'));
                    kycModal.show();
                @endif

                document.querySelectorAll('.copy-account-number').forEach(button => {
                    button.addEventListener('click', function() {
                        const acctNo = this.getAttribute('data-account');
                        navigator.clipboard.writeText(acctNo);
                        this.innerText = 'Copied!';
                        setTimeout(() => {
                            this.innerText = 'Copy';
                        }, 2000);
                    });
                });
            </script>
        @endpush

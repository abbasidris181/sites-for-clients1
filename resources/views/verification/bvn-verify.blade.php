@extends('layouts.dashboard')

@section('title', $title)
@section('content')
    <div class="row">
        <div class="mb-3 mt-1">
            <h4 class="mb-1">Welcome back, {{ auth()->user()->name ?? 'User' }} 👋</h4>
        </div>
        <div class="col-lg-12 grid-margin d-flex flex-column">
            <div class="row">

                <div class="col-xl-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title m-0">
                                {{ $title }}
                            </div>
                        </div>
                        <div class="card-body ">

                            {{-- <div class="alert alert-danger shadow-sm">
                                <center><svg class="d-block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                        width="36" height="36" fill="currentColor">
                                        <path
                                            d="M12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12C22 17.5228 17.5228 22 12 22ZM11 11V17H13V11H11ZM11 7V9H13V7H11Z">
                                        </path>
                                    </svg>
                                    Please be aware that N{{ $BVNFee->amount }}.verification fee
                                    will be deducted from your wallet balance regardless of the
                                    outcome, except in cases where the BVN is not successfully
                                    verified due to a successful verification not being possible
                                    (e.g. data not found). In such cases, the fee will still be
                                    charged.
                                </center>
                            </div> --}}

                            <div class="alert alert-danger alert-dismissible text-center" id="errorMsg"
                                style="display:none;" role="alert">
                                <small id="message">Processing your request.</small>
                            </div>
                            <div class="row text-center">
                                <div class="col-md-12">
                                    @if ($BVNFee)
                                        <form id="verifyForm" name="verifyForm" method="POST" action="{{ route($submitRoute) }}" data-loprecord-request>
                                            @csrf
                                            <div class="row mb-3">
                                                <div class="col-md-12 mx-auto">
                                                </div>
                                                <div class="col-md-12">
                                                    <p class="text-muted mb-2">Verify BVN Number</p>
                                                    <input type="text" id="bvn" name="bvn" value=""
                                                        placeholder="11-digit BVN"
                                                        class="form-control text-center" maxlength="11" required />
                                                </div>
                                                <div class="col-md-12 mx-auto">
                                                </div>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input type="checkbox" id="lookup-consent" name="consent" value="1" class="form-check-input" required>
                                                <label class="form-check-label" for="lookup-consent">I have consent to verify this identity.</label>
                                            </div>
                                            <button type="submit" id="verifyBVN" class="btn btn-primary"><i
                                                    class="lar la-check-circle"></i>
                                                Check BVN
                                                Details (₦ {{$BVNFee->amount}})</button>
                                        </form>
                                    @else
                                        <p class="alert alert-warning" role="status">This service is currently unavailable.</p>
                                    @endif
                                </div>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-12 mt-2">
                    <div class="card custom-card">
                        <div class="card-header justify-content-between">
                            <div class="card-title m-0">
                                <i class="ri-user-search-line fw-bold"></i> Verified Information
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="col-md-12 row">
                                <div class="alert alert-danger alert-dismissible text-center" id="errorMsg2"
                                    style="display:none;" role="alert">
                                    <small id="message2">Processing your request.</small>
                                </div>

                                <div class="validation-info col-md-12 mb-2 hidden" id="validation-info">
                                    <center>
                                        <img src="{{ asset('assets/images/search.png') }}" width="20%" alt="Search Icon">
                                        <p class="mt-5">This section will display search results </p>
                                    </center>
                                </div>


                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('verification.partials.bvn-history')
@endsection
@push('scripts')
    <script defer src="{{ asset('assets/js/loprecord-verification.js') }}"></script>
@endpush

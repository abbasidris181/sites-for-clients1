@extends('layouts.dashboard')

@section('title', 'Verify BVN by Phone')

@section('content')
    <div class="card">
        <div class="card-body">
            <h1 class="h4">Verify BVN by Phone</h1>

            @if ($service)
                <form method="POST" action="{{ route('user.bvnPhoneRetrieve') }}" data-loprecord-request>
                    @csrf
                    <div class="mb-3">
                        <label for="bvn-phone" class="form-label">Phone number linked to the BVN</label>
                        <input type="tel" id="bvn-phone" name="phone_number" class="form-control" inputmode="numeric"
                            placeholder="11-digit phone number starting with 0"
                            pattern="0[0-9]{10}" maxlength="11" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="consent" id="bvn-phone-consent" class="form-check-input" value="1" required>
                        <label for="bvn-phone-consent" class="form-check-label">I have consent to verify this identity.</label>
                    </div>
                    <button class="btn btn-primary" type="submit">Verify BVN (₦{{ number_format($service->amount, 2) }})</button>
                </form>
                <div class="alert alert-danger mt-3" data-loprecord-error role="alert" hidden></div>
                <div id="validation-info" aria-live="polite"></div>
            @else
                <p class="alert alert-warning mb-0">This service is currently unavailable.</p>
            @endif
        </div>
    </div>
    @include('verification.partials.bvn-history')
@endsection

@push('scripts')
    <script defer src="{{ asset('assets/js/loprecord-verification.js') }}"></script>
@endpush

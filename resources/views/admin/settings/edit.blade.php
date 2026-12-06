@extends('layouts.dashboard')

@section('content')
<div class="row">
    <div class="col-md-8 offset-md-2">
        <h1 class="mb-4">Site Settings</h1>

        {{-- Success message --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Error messages --}}
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>There were some problems with your input:</strong>
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form action="{{ route('admin.site-settings.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="card mb-4">
                <div class="card-body">
                    <label class="form-label fw-semibold" for="logo">Site logo</label>
                    @if ($logoUrl = $settings?->logoUrl())
                        <div class="mb-3">
                            <img src="{{ $logoUrl }}" alt="Current site logo" class="site-logo-preview">
                        </div>
                    @endif
                    <input class="form-control @error('logo') is-invalid @enderror" type="file" id="logo"
                        name="logo" accept="image/png,image/jpeg,image/webp" aria-describedby="logo-help">
                    <div id="logo-help" class="form-text">PNG, JPEG, or WebP, up to 2 MB. Upload a new file to replace the current logo.</div>
                    @error('logo')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <label class="form-label fw-semibold" for="wallet_funding_notice">Fund Wallet message</label>
                    <textarea class="form-control @error('wallet_funding_notice') is-invalid @enderror"
                        placeholder="Enter the instructions shown when customers select Fund Wallet"
                        name="wallet_funding_notice" id="wallet_funding_notice" rows="5" maxlength="3000"
                        aria-describedby="wallet-funding-notice-help">{{ old('wallet_funding_notice', $settings?->wallet_funding_notice) }}</textarea>
                    <div class="form-text" id="wallet-funding-notice-help">
                        Shown when users click Fund Wallet. Leave blank to hide the message.
                    </div>
                    @error('wallet_funding_notice')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            {{-- Enable Home Page --}}
            <div class="form-check form-switch mb-3">
                <input
                    class="form-check-input"
                    type="checkbox"
                    name="home_enabled"
                    id="home_enabled"
                    value="1"
                    {{ old('home_enabled', $settings->home_enabled ?? false) ? 'checked' : '' }}
                >
                <label class="form-check-label" for="home_enabled">
                    Enable Home Page
                </label>
            </div>

            {{-- Enable Login Page --}}
           {{-- Enable Login Page --}}
<div class="form-check form-switch mb-3">
    <input
        class="form-check-input"
        type="checkbox"
        name="login_enabled"
        id="login_enabled"
        value="1"
        {{ old('login_enabled', $settings->login_enabled ?? false) ? 'checked' : '' }}
    >
    <label class="form-check-label" for="login_enabled">
        Enable Login Page
    </label>

    {{-- Description: Admin access even if login is disabled --}}
    <small class="text-muted d-block mt-1">
        If disabled, normal users cannot access the login page. Admins can still log in via:
        <code>{{ url('auth/login?admin=1') }}</code>
    </small>
</div>



            <div class="form-check form-switch mb-4">
                <input
                    class="form-check-input"
                    type="checkbox"
                    name="register_enabled"
                    id="register_enabled"
                    value="1"
                    {{ old('register_enabled', $settings->register_enabled ?? false) ? 'checked' : '' }}
                >
                <label class="form-check-label" for="register_enabled">
                    Enable Register Page
                </label>
            </div>

            <button type="submit" class="btn btn-primary w-100">Save Settings</button>
        </form>
    </div>
</div>
@endsection

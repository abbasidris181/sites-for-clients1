@extends('layouts.dashboard')

@section('title', ucfirst($direction).' User')

@section('content')
    <div class="card" style="max-width: 36rem;">
        <div class="card-body">
            <h1 class="h4 mb-4">{{ ucfirst($direction) }} User</h1>
            @include('common.message')

            <form method="POST" action="{{ route('admin.wallet-adjustments.store', $direction) }}">
                @csrf
                <input type="hidden" name="request_id" value="{{ old('request_id', $requestId) }}">

                <div class="mb-3">
                    <label for="wallet-email" class="form-label">User email</label>
                    <input type="email" id="wallet-email" name="email" value="{{ old('email') }}"
                        placeholder="Customer email address"
                        class="form-control @error('email') is-invalid @enderror" maxlength="255" required>
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="wallet-amount" class="form-label">Amount (₦)</label>
                    <input type="number" id="wallet-amount" name="amount" value="{{ old('amount') }}"
                        placeholder="0.00"
                        class="form-control @error('amount') is-invalid @enderror" min="0.01" step="0.01"
                        max="9999999999999.99" required>
                    @error('amount')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn {{ $direction === 'credit' ? 'btn-primary' : 'btn-danger' }}">
                    {{ ucfirst($direction) }} Wallet
                </button>
            </form>
        </div>
    </div>
@endsection

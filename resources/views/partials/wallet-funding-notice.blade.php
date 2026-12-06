@if (filled($settings?->wallet_funding_notice))
    <div class="alert alert-info wallet-funding-notice">{{ $settings->wallet_funding_notice }}</div>
@endif

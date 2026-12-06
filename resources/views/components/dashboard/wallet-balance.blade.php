@props(['balance'])

<div class="card wallet-summary mb-4">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="wallet-summary-icon d-inline-flex align-items-center justify-content-center" aria-hidden="true">
                <i class="mdi mdi-wallet-outline mdi-24px"></i>
            </span>
            <div>
                <p class="text-muted mb-1">Main wallet</p>
                <p class="wallet-summary-amount mb-0">₦{{ number_format($balance, 2) }}</p>
            </div>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#walletModal">
            Fund Wallet
        </button>
    </div>
</div>

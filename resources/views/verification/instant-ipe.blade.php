@extends('layouts.dashboard')

@section('title', 'Instant IPE')

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <h1 class="h4">Instant IPE</h1>
            @if ($service)
                <form method="POST" action="{{ route('user.instant-ipe.store') }}" data-ipe-bulk>
                    @csrf
                    <div class="mb-3">
                        <label for="ipe-tracking-ids" class="form-label">Tracking IDs</label>
                        <textarea id="ipe-tracking-ids" name="tracking_ids" class="form-control" rows="6"
                            placeholder="Paste up to 50 tracking IDs, one per line"
                            maxlength="2000" spellcheck="false" autocapitalize="off" required
                            aria-describedby="ipe-tracking-help"></textarea>
                        <div id="ipe-tracking-help" class="form-text">
                            Enter up to 50 IDs of 15 letters or digits each. Separate them with new lines, spaces, or commas.
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit requests (₦{{ number_format($service->amount, 2) }} per accepted ID)</button>
                </form>
                <div class="mt-3" data-ipe-progress role="status" hidden></div>
                <ul class="mt-2 mb-0" data-ipe-results hidden></ul>
            @else
                <p class="alert alert-warning mb-0">New Instant IPE requests are currently unavailable.</p>
            @endif
        </div>
    </div>

    <div class="card" data-ipe-history data-history-url="{{ route('user.instant-ipe.index') }}">
        <div class="card-body">
            <h2 class="h5">Request history</h2>
            <p class="text-muted">Status checks are free.</p>

            @forelse ($requests as $request)
                <div class="border rounded p-3 mb-3" data-ipe-record>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <strong>{{ $request->tracking_id }}</strong>
                            <span class="badge bg-light text-dark" data-ipe-status-text>{{ $request->status === 'New' ? 'In Progress' : $request->status }}</span>
                            <span class="badge bg-success" data-ipe-refunded @if (!$request->refunded_at) hidden @endif>Refunded</span>
                        </div>
                        <form method="POST" action="{{ route('user.instant-ipe.check', $request->id) }}" data-ipe-status>
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary">Check status</button>
                        </form>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-2">Reply</dt>
                        <dd class="col-sm-10 text-break" style="white-space: pre-wrap" data-ipe-reply>{{ $request->result['reply'] ?? '—' }}</dd>
                        <dt class="col-sm-2">NIN</dt>
                        <dd class="col-sm-10 mb-0" data-ipe-nin>{{ $request->result['nin'] ?? '—' }}</dd>
                    </dl>
                    <div class="mt-2" data-ipe-status-message role="status" hidden></div>
                </div>
            @empty
                <p class="text-muted mb-0">No Instant IPE requests yet.</p>
            @endforelse

        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/instant-ipe.js') }}" defer></script>
@endpush

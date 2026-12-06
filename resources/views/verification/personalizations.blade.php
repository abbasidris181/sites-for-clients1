@extends('layouts.dashboard')

@section('title', 'NIN Personalization')

@section('content')
    <div class="card mb-4">
        <div class="card-body">
            <h1 class="h4">NIN Personalization</h1>
            @if ($service)
                <form method="POST" action="{{ route('user.ninTrackRetrieve') }}" data-loprecord-request>
                    @csrf
                    <div class="mb-3">
                        <label for="tracking-id" class="form-label">Tracking ID</label>
                        <input id="tracking-id" type="text" name="trackingId" class="form-control"
                            placeholder="15-character tracking ID"
                            value="{{ $trackingId }}" pattern="[A-Za-z0-9]{15}" minlength="15" maxlength="15" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit request (₦{{ number_format($service->amount, 2) }})</button>
                </form>
            @else
                <p class="alert alert-warning mb-0">New personalization requests are currently unavailable.</p>
            @endif
            <div class="alert alert-danger mt-3" data-loprecord-error role="alert" hidden></div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h2 class="h5">Request history</h2>
            <p class="text-muted">Status checks are free.</p>

            @forelse ($requests as $request)
                <div class="border rounded p-3 mb-3" data-loprecord-scope>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <strong>{{ $request->tracking_id }}</strong>
                            <span class="badge bg-light text-dark">{{ $request->status }}</span>
                            @if ($request->express)
                                <span class="badge bg-primary">Express</span>
                            @endif
                        </div>

                        @if ($request->status !== 'Failed' && ! $request->verification_id)
                            <form method="POST" action="{{ route('user.personalization.check', $request->id) }}" data-loprecord-request>
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary">Check status</button>
                            </form>
                        @endif
                    </div>

                    @if ($request->verification)
                        <details class="mt-2">
                            <summary>View result</summary>
                            @include('verification.partials.loprecord-result', ['verification' => $request->verification])
                        </details>
                    @endif
                    <div class="alert alert-danger mt-3" data-loprecord-error role="alert" hidden></div>
                </div>
            @empty
                <p class="text-muted mb-0">No personalization requests yet.</p>
            @endforelse

        </div>
    </div>
@endsection

@push('scripts')
    <script defer src="{{ asset('assets/js/loprecord-verification.js') }}"></script>
@endpush

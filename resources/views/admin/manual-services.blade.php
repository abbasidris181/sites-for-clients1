@extends('layouts.dashboard')
@section('title', 'Service Requests')
@section('content')
<div class="card"><div class="card-body">
<h4 class="card-title">Service Requests</h4>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@forelse($requests as $item)
<article class="border rounded p-3 mb-3">
    <h5>{{ $item->service_name }}</h5>
    <p>{{ $item->transaction?->referenceId ?? 'REQ-'.$item->id }} · {{ $item->user->name ?? 'User' }} · {{ $item->created_at->format('d M Y H:i') }}</p>
    <dl class="row">@foreach($item->details as $name => $value)<dt class="col-sm-4">{{ ucwords(str_replace('_', ' ', $name)) }}</dt><dd class="col-sm-8 text-break">{{ $value }}</dd>@endforeach</dl>
    @if($item->picture_path)<a class="btn btn-sm btn-outline-primary mb-3" target="_blank" rel="noopener" href="{{ route('admin.manual-services.picture', $item) }}">View applicant picture</a>@endif
    <form method="POST" action="{{ route('admin.manual-services.update', $item) }}">
        @csrf @method('PATCH')
        <div class="mb-2"><label class="form-label" for="status-{{ $item->id }}">Status</label><select id="status-{{ $item->id }}" class="form-select" name="status" required>@foreach(['Pending', 'Processing', 'Successful', 'Rejected'] as $status)<option @selected($item->status === $status)>{{ $status }}</option>@endforeach</select></div>
        <div class="mb-2"><label class="form-label" for="reply-{{ $item->id }}">Reply to applicant</label><textarea id="reply-{{ $item->id }}" class="form-control" name="comment" maxlength="5000" rows="3" placeholder="Enter a reply to the applicant">{{ $item->comment }}</textarea></div>
        <button class="btn btn-primary btn-sm">Update request</button>
    </form>
</article>
@empty<p>No requests yet.</p>@endforelse
{{ $requests->links('vendor.pagination.bootstrap-5') }}
</div></div>
@endsection

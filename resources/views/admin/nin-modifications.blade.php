@extends('layouts.dashboard')
@section('title', 'NIN Modification Requests')
@section('content')
<div class="card"><div class="card-body">
    <h4 class="card-title">NIN Modification Requests</h4>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    @forelse($requests as $item)
        <div class="border rounded p-3 mb-3">
            <h5>NMOD-{{ $item->id }} — {{ $types[$item->type] ?? $item->type }}</h5>
            <p>{{ $item->user->name ?? 'User' }} · {{ $item->created_at->format('d M Y H:i') }}</p>
            <dl class="row">
                <dt class="col-sm-3">NIN</dt><dd class="col-sm-9">{{ $item->nin }}</dd>
                @foreach($item->details as $key => $value)<dt class="col-sm-3">{{ ucwords(str_replace('_', ' ', $key)) }}</dt><dd class="col-sm-9 text-break">{{ $value }}</dd>@endforeach
            </dl>
            <a class="btn btn-sm btn-outline-primary mb-3" href="{{ route('admin.nin-modifications.picture', $item) }}" target="_blank" rel="noopener">View applicant picture</a>
            <form action="{{ route('admin.nin-modifications.update', $item) }}" method="POST">
                @csrf @method('PATCH')
                <div class="mb-2"><label for="status-{{ $item->id }}" class="form-label">Status</label><select id="status-{{ $item->id }}" name="status" class="form-select" required>@foreach(['Pending', 'Processing', 'Successful', 'Rejected'] as $status)<option @selected($item->status === $status)>{{ $status }}</option>@endforeach</select></div>
                <div class="mb-2"><label for="comment-{{ $item->id }}" class="form-label">Response to applicant</label><textarea id="comment-{{ $item->id }}" name="comment" class="form-control" maxlength="2000" placeholder="Enter a reply to the applicant">{{ $item->comment }}</textarea></div>
                <button type="submit" class="btn btn-primary btn-sm">Update request</button>
            </form>
        </div>
    @empty<p>No modification requests yet.</p>@endforelse
    {{ $requests->links('vendor.pagination.bootstrap-5') }}
</div></div>
@endsection

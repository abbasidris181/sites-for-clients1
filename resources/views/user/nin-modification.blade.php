@extends('layouts.dashboard')
@section('title', 'NIN Modification')
@section('content')
<div class="row">
    <div class="col-lg-8 mx-auto grid-margin">
        <div class="card"><div class="card-body">
            <h4 class="card-title">NIN MODIFICATION</h4>
            <p class="card-description">Select a modification type and provide the applicant's details.</p>
            @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())
                <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @if($services->isEmpty())<div class="alert alert-info">NIN modification services are currently unavailable. Please check back later.</div>@endif
            <p class="text-muted">The selected service fee will be deducted from your wallet when you submit.</p>
            <form method="POST" action="{{ route('user.nin-modification.store') }}" enctype="multipart/form-data" id="modification-form">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="modification-type">Modification type</label>
                    <select class="form-select text-dark" id="modification-type" name="type" required>
                        <option value="">-- Select modification --</option>
                        @foreach($types as $value => $label)
                            @if(isset($services[$codes[$value]]))
                                <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }} — ₦{{ number_format($services[$codes[$value]]->amount, 2) }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <fieldset id="modification-fields" hidden disabled>
                    <div class="mb-3">
                        <label class="form-label" for="nin">NIN</label>
                        <input class="form-control" id="nin" name="nin" value="{{ old('nin') }}" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" title="Enter an 11-digit NIN" required placeholder="11-digit NIN">
                    </div>
                    @foreach(['firstname' => 'First name', 'middlename' => 'Middle name', 'surname' => 'Surname', 'address' => 'Address', 'phone_number' => 'Phone number', 'new_dob' => 'New date of birth'] as $field => $label)
                        <div class="mb-3 modification-field" data-type="{{ in_array($field, ['firstname', 'middlename', 'surname']) ? 'name' : (['phone_number' => 'phone', 'new_dob' => 'dob'][$field] ?? $field) }}" hidden>
                            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                            @if($field === 'address')
                                <textarea class="form-control" id="address" name="address" maxlength="1000" rows="3" disabled placeholder="Enter the new residential address">{{ old('address') }}</textarea>
                            @else
                                <input class="form-control" id="{{ $field }}" name="{{ $field }}" value="{{ old($field) }}" type="{{ $field === 'new_dob' ? 'date' : ($field === 'phone_number' ? 'tel' : 'text') }}" @if($field === 'phone_number') inputmode="numeric" pattern="[0-9]{11}" maxlength="11" title="Enter an 11-digit phone number" @elseif($field === 'new_dob') max="{{ now()->toDateString() }}" @else maxlength="100" @endif disabled @if($field !== 'new_dob') placeholder="{{ $field === 'phone_number' ? '11-digit phone number' : $label }}" @endif>
                            @endif
                        </div>
                    @endforeach
                    <div class="mb-3">
                        <label class="form-label" for="applicant-picture">Applicant picture</label>
                        <input class="form-control" type="file" id="applicant-picture" name="applicant_picture" accept="image/jpeg,image/png" required>
                        <small class="text-muted">JPG or PNG, maximum 5 MB. Select the picture again if validation fails.</small>
                    </div>
                    <button class="btn btn-primary" type="submit">Submit request</button>
                </fieldset>
                <noscript><p class="alert alert-info">Enable JavaScript to select a modification and complete this form.</p></noscript>
            </form>
        </div></div>
    </div>
    <div class="col-12 grid-margin"><div class="card"><div class="card-body">
        <h4 class="card-title">Your modification requests</h4>
        @include('partials.request-history', ['historyPrefix' => 'NMOD-', 'historyTypes' => $types])
    </div></div></div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('modification-type');
    const fields = document.getElementById('modification-fields');
    function updateFields() {
        fields.hidden = !select.value;
        fields.disabled = !select.value;
        document.querySelectorAll('.modification-field').forEach(function (group) {
            const active = group.dataset.type === select.value;
            group.hidden = !active;
            group.querySelectorAll('input, textarea').forEach(function (input) {
                input.disabled = !active;
                input.required = active;
            });
        });
    }
    select.addEventListener('change', updateFields);
    updateFields();
    document.getElementById('modification-form').addEventListener('submit', function () {
        const button = this.querySelector('button[type="submit"]');
        button.disabled = true;
        button.textContent = 'Submitting...';
    });
});
</script>
@endpush

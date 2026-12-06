@extends('layouts.dashboard')
@section('title', $definition['title'])
@section('content')
<div class="row">
<div class="col-lg-10 mx-auto grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">{{ $definition['title'] }}</h4>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($legacyBvnPhone)
        <p><a href="{{ route('user.verify-bvn-by-phone') }}">Open Verify BVN by Phone</a> to submit a new verification.</p>
    @else
    @if($services->isEmpty())<div class="alert alert-info">This service is currently unavailable. Please check back later.</div>@endif
    <p class="text-muted">The selected service fee will be deducted from your wallet when you submit.</p>
    <form method="POST" action="{{ route('user.manual-services.store', $group) }}" enctype="multipart/form-data" id="service-form">
        @csrf
        <div class="mb-4">
            <label for="service-option" class="form-label">Service type</label>
            <select id="service-option" name="option" class="form-select" required>
                <option value="">-- Select service --</option>
                @foreach($definition['options'] as $key => $option)
                    @if(isset($services[$option['code']]))<option value="{{ $key }}" @selected(old('option') === $key)>{{ $option['label'] }} — ₦{{ number_format($services[$option['code']]->amount, 2) }}</option>@endif
                @endforeach
            </select>
        </div>
        @foreach($definition['options'] as $key => $option)
        <fieldset class="service-fields" data-option="{{ $key }}" hidden disabled>
            @foreach($option['sections'] as $section => $fields)
            <section class="border rounded p-3 mb-4">
                <h5 class="mb-3">{{ $section }}</h5><div class="row">
                @foreach($fields as $name => $field)
                <div class="{{ in_array($field['kind'], ['file']) || $name === 'address' ? 'col-12' : 'col-md-6' }} mb-3">
                    <label class="form-label" for="{{ $key }}-{{ $name }}">{{ $field['label'] }}</label>
                    @if($field['kind'] === 'gender')
                        <select id="{{ $key }}-{{ $name }}" name="{{ $name }}" class="form-select" required><option value="">Select gender</option>@foreach(['Male', 'Female'] as $gender)<option @selected(old($name) === $gender)>{{ $gender }}</option>@endforeach</select>
                    @elseif($field['kind'] === 'optional-email')
                        <input type="email" id="{{ $key }}-{{ $name }}" name="{{ $name }}" class="form-control"
                            value="{{ old($name) }}" placeholder="name@example.com" maxlength="254">
                    @elseif($name === 'address')
                        <textarea id="{{ $key }}-{{ $name }}" name="{{ $name }}" class="form-control" maxlength="1000" rows="3" required placeholder="Enter the residential address">{{ old($name) }}</textarea>
                    @else
                        <input id="{{ $key }}-{{ $name }}" name="{{ $name }}" class="form-control" type="{{ ['file' => 'file', 'date' => 'date'][$field['kind']] ?? 'text' }}" @if($field['kind'] !== 'file') value="{{ old($name) }}" @endif required
                        @if(!in_array($field['kind'], ['file', 'date'], true)) placeholder="{{ match ($field['kind']) { 'tracking' => '15-character tracking ID', 'digits' => '11-digit '.strtolower($field['label']), default => $field['label'] } }}" @endif
                        @if($field['kind'] === 'digits') inputmode="numeric" pattern="[0-9]{11}" maxlength="11" title="Enter exactly 11 digits"
                        @elseif($field['kind'] === 'tracking') pattern="[A-Za-z0-9]{15}" maxlength="15" title="Enter exactly 15 letters or numbers"
                        @elseif($field['kind'] === 'date') max="{{ now()->toDateString() }}"
                        @elseif($field['kind'] === 'file') accept="image/jpeg,image/png"
                        @else maxlength="150" @endif>
                        @if($field['kind'] === 'file')<small class="text-muted">JPG or PNG, maximum 5 MB. Select the picture again if validation fails.</small>@endif
                    @endif
                </div>
                @endforeach
                </div>
            </section>
            @endforeach
            <button class="btn btn-primary" type="submit">Submit request</button>
        </fieldset>
        @endforeach
        <noscript><p>Enable JavaScript to complete this form.</p></noscript>
    </form>
    @endif
</div></div></div>
<div class="col-12 grid-margin"><div class="card"><div class="card-body">
    <h4 class="card-title">Request history</h4>
    @include('partials.request-history', ['historyPrefix' => 'REQ-', 'historyTypes' => []])
</div></div></div>
</div>
@endsection
@unless ($legacyBvnPhone)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const select = document.getElementById('service-option');
    function update() {
        document.querySelectorAll('.service-fields').forEach(function (fields) {
            const active = fields.dataset.option === select.value;
            fields.disabled = !active;
            fields.hidden = !active;
        });
    }
    select.addEventListener('change', update);
    update();
    document.getElementById('service-form').addEventListener('submit', function () {
        this.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = true; button.textContent = 'Submitting...'; });
    });
});
</script>
@endpush
@endunless

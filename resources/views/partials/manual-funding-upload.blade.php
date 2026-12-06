<form method="POST" action="{{ route('user.manual-funding.store') }}" enctype="multipart/form-data" class="my-3">
    @csrf
    <label for="funding-image" class="form-label fw-semibold">Upload proof of payment</label>
    <input type="file" name="funding_image" id="funding-image" accept="image/png,image/jpeg,image/webp" required
        class="form-control {{ $errors->manualFunding->has('funding_image') ? 'is-invalid' : '' }}"
        aria-describedby="funding-image-help">
    <div id="funding-image-help" class="form-text">PNG, JPEG, or WebP, up to 2 MB.</div>
    @error('funding_image', 'manualFunding')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    <button type="submit" class="btn btn-primary mt-2">Send to Admin</button>
</form>

@if ($errors->manualFunding->any())
    @push('scripts')
        <script>
            bootstrap.Modal.getOrCreateInstance(document.getElementById('walletModal')).show();
        </script>
    @endpush
@endif

@extends('layouts.dashboard')

@section('title', 'Modify Services')
@push('styles')
@endpush
@section('content')
    <div class="row">
        <div class="mb-3 mt-1">
            <h4 class="mb-1">Welcome back, {{ auth()->user()->name ?? 'User' }} 👋</h4>
        </div>
        <div class="col-lg-12 grid-margin d-flex flex-column">
            <div class="row">
                <div class="col-xl-12">
                    <div class="card custom-card ">
                        <div class="card-header">
                            <h5 class="card-title">Modify Service</h5>
                        </div>
                        <div class="card-body">
                            @if (session('success'))
                                <div class="alert alert-success alert-dismissible fade show" role="alert">
                                    {!! session('success') !!}
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif


                            @if ($errors->any())
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <ul>
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('admin.services.update', $service->id) }}">
                                @csrf
                                @method('PUT')

                                <div class="mb-3">
                                    <label class="form-label">Service Code</label>
                                    <input type="text" disabled name="service_code" class="form-control"
                                        placeholder="Service code"
                                        value="{{ $service->service_code }}" readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Name</label>
                                    <input type="text" disabled name="name" class="form-control" readonly
                                        placeholder="Service name"
                                        value="{{ $service->name }}" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Amount (₦)</label>
                                    <input type="number" name="amount" min="0" max="9999999999999.99" step="0.01" class="form-control" value="{{ old('amount', $service->amount) }}"
                                        placeholder="0.00"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control" placeholder="Describe this service">{{ $service->description }}</textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Status</label>
                                    <select name="status" class="form-select" required>
                                        <option value="enabled" {{ $service->status == 'enabled' ? 'selected' : '' }}>
                                            Enabled
                                        </option>
                                        <option value="disabled" {{ $service->status == 'disabled' ? 'selected' : '' }}>
                                            Disabled
                                        </option>
                                    </select>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input type="hidden" name="is_hidden" value="0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is-hidden"
                                        name="is_hidden" value="1" @checked(old('is_hidden', $service->is_hidden))>
                                    <label class="form-check-label" for="is-hidden">Hide service</label>
                                    <div class="form-text">Hide this service from customer navigation.</div>
                                </div>

                                <button type="submit" class="btn btn-primary"><i class="bx bx-save"></i>
                                    Update Service</button>
                                <a href="{{ route('admin.services.index') }}" class="btn btn-danger"><i
                                        class="bx bx-arrow-back"></i> Cancel</a>
                            </form>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>


@endsection

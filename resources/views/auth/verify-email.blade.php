@extends('layouts.auth')

@section('title', 'Verify Email')

@section('content')
    <div class="content-wrapper d-flex align-items-center justify-content-center">
        <div class="card w-100" style="max-width: 32rem;">
            <div class="card-body">
                <h1 class="h4 mb-3">Verify your email</h1>
                <p>Open the verification link sent to <strong>{{ auth()->user()->email }}</strong> to continue.</p>

                @include('common.message')

                <form method="POST" action="{{ route('verification.send') }}" class="d-inline-block me-2">
                    @csrf
                    <button type="submit" class="btn btn-primary">Send verification link</button>
                </form>
                <form method="POST" action="{{ route('logout') }}" class="d-inline-block">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Sign out</button>
                </form>
            </div>
        </div>
    </div>
@endsection

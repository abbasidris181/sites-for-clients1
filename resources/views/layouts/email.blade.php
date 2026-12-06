<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Bootstrap Css -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body style="background-color: #f8fafc; color: #1e293b;">
    <header id="page-topbar" class="p-2" style="background-color: #0f172a; padding: 1rem;">
        <div class="navbar-header">
            <div class="text-center justify-content-center">
                <!-- LOGO -->
                <div class="navbar-brand-box">
                    <a href="{{ url('/') }}" class="logo logo-light" target="_blank">
                        @if ($logoUrl = $settings?->logoUrl())
                            <img src="{{ $logoUrl }}" alt="{{ config('app.name') }}" height="42" style="max-width: 180px; object-fit: contain;">
                        @else
                            <span class="logo-lg fw-bold" style="color: #f8fafc;">{{ config('app.name') }}</span>
                        @endif
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        @yield('content')
    </div>


    <div class="row mt-2 card col-md-6 m-auto p-4 rounded text-center">
        Sincerely,
        <br>
        {{ config('app.name') }}
        <br>
        <a href="{{ url('/') }}" style="color: #0369a1;"> {{ config('app.name') }}</a>
    </div>

</body>

</html>

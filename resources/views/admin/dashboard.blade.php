@extends('layouts.dashboard')

@section('title', 'Admin Dashboard')

@section('content')
    <div class="mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h1 class="h4 mb-0">Admin Dashboard</h1>
        <a href="{{ route('user.dashboard') }}" class="btn btn-outline-primary">Back to User Dashboard</a>
    </div>

    @include('common.message')

    <div class="card mb-4">
        <form class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3"
            method="POST" action="{{ route('admin.site-settings.email-verification') }}">
            @csrf
            @method('PATCH')
            <div>
                <input type="hidden" name="email_verification_required" value="0">
                <div class="form-check form-switch mb-1">
                    <input type="checkbox" class="form-check-input" role="switch" id="email-verification-required"
                        name="email_verification_required" value="1"
                        aria-describedby="email-verification-help"
                        @checked(old('email_verification_required', $settings?->email_verification_required))>
                    <label class="form-check-label fw-semibold" for="email-verification-required">
                        Require email verification
                    </label>
                </div>
                <p class="text-muted mb-0" id="email-verification-help">When enabled, unverified users must verify their email to access their account.</p>
            </div>
            <button type="submit" class="btn btn-outline-primary">Save</button>
        </form>
    </div>

    @isset($metrics)
        <div class="row g-3 g-sm-4 mb-4">
            @foreach ($metrics as $metric)
                <div class="col-6 col-sm-5 col-md-4">
                    <x-dashboard.metric :title="$metric['title']"
                                        :value="$metric['value']"
                                        :icon="$metric['icon']"
                                        :bg="$metric['bg']"
                                        :href="$metric['href']" />
                </div>
            @endforeach
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <div class="card mb-2">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Funding and Expenses Today</h5>
                    </div>
                    <div class="card-body">
                        <div style="max-height: 300px;">
                            <canvas id="depositBreakdownChart"
                                    style="height: 100%; max-height: 300px;"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Top Funders Today</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="fundingChart"
                                width="600"
                                height="400"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-primary" href="{{ route('admin.manual-services.index') }}">Service Requests</a>
            <a class="btn btn-outline-primary" href="{{ route('admin.users.index') }}">Manage Users</a>
        </div>
    @endisset
@endsection

@isset($metrics)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const data = @json($depositChartData);
                const labels = Object.keys(data);
                const values = Object.values(data);

                const ctx = document.getElementById('depositBreakdownChart');
                if (ctx) {
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: labels,
                            datasets: [{
                                label: 'Deposits Breakdown',
                                data: values,
                                backgroundColor: [
                                    'rgba(25, 135, 84, 0.7)',
                                    'rgba(255, 193, 7, 0.7)',
                                    'rgba(220, 53, 69, 0.7)'
                                ],
                                borderColor: [
                                    'rgba(25, 135, 84, 1)',
                                    'rgba(255, 193, 7, 1)',
                                    'rgba(220, 53, 69, 1)'
                                ],
                                borderWidth: 1
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom'
                                },
                                tooltip: {
                                    callbacks: {
                                        label: context =>
                                            `${context.label}: ₦${context.parsed.toLocaleString()}`
                                    }
                                }
                            }
                        }
                    });
                }
            });
        </script>
        <script>
            const ctx = document.getElementById('fundingChart').getContext('2d');

            const data = {
                labels: @json($topFunders->pluck('name')), // user names
                datasets: [{
                    label: 'Top 5 Funders Today',
                    data: @json($topFunders->pluck('total_funding')), // funding amounts
                    backgroundColor: [
                        'rgba(75, 192, 192, 0.6)',
                        'rgba(54, 162, 235, 0.6)',
                        'rgba(255, 206, 86, 0.6)',
                        'rgba(255, 99, 132, 0.6)',
                        'rgba(153, 102, 255, 0.6)'
                    ],
                    borderColor: '#fff',
                    borderWidth: 1,
                }]
            };

            new Chart(ctx, {
                type: 'bar',
                data: data,
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let index = context.dataIndex;
                                    let email = @json($topFunders->pluck('email'))[index];
                                    let amount = context.formattedValue;
                                    return email + ': ₦' + amount;
                                }
                            }
                        },
                        title: {
                            display: true,
                            text: 'Top 5 Funders for Today'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return '₦' + value.toLocaleString();
                                }
                            }
                        }
                    }
                }

            });
        </script>
    @endpush
@endisset

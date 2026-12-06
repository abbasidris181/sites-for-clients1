@extends('layouts.dashboard')

@section('title', 'Manual Funding')

@section('content')
    <div class="card">
        <div class="card-body">
            <h1 class="h4 mb-4">Manual Funding</h1>

            @if ($submissions->isEmpty())
                <p class="text-muted mb-0">No funding images have been submitted.</p>
            @else
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th scope="col">User email</th>
                                <th scope="col">Proof of payment</th>
                                <th scope="col">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($submissions as $submission)
                                <tr>
                                    <td>{{ $submission->email }}</td>
                                    <td>
                                        <a href="{{ route('admin.manual-funding.image', $submission) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('admin.manual-funding.image', $submission) }}"
                                                alt="View proof of payment from {{ $submission->email }}"
                                                loading="lazy" class="border rounded"
                                                style="width: 96px; height: 72px; object-fit: contain;">
                                        </a>
                                    </td>
                                    <td>{{ $submission->created_at->format('d M Y, H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $submissions->links('pagination::bootstrap-5') }}
            @endif
        </div>
    </div>
@endsection

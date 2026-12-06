<div class="card mt-3">
    <div class="card-body">
        <h2 class="h5">Verification history</h2>
        @if ($latestVerifications->isEmpty())
            <p class="text-muted mb-0">No verification requests yet.</p>
        @else
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">BVN</th>
                            <th scope="col">Name</th>
                            <th scope="col">Date verified</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($latestVerifications as $verification)
                            <tr>
                                <td>{{ $verification->idno }}</td>
                                <td>{{ trim(implode(' ', array_filter([$verification->first_name, $verification->middle_name, $verification->last_name]))) ?: '—' }}</td>
                                <td>{{ $verification->created_at?->format('d M Y, H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

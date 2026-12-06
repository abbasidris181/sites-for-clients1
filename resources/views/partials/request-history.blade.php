<div class="table-responsive"><table class="table">
<thead><tr><th>Transaction ID</th><th>Service Type</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
<tbody>
@forelse($requests as $item)
<tr>
<td>{{ $item->transaction?->referenceId ?? ($historyPrefix . $item->id) }}</td>
<td>{{ $historyTypes[$item->type] ?? $item->service_name }}</td>
<td>{{ $item->status }}</td>
<td>{{ $item->created_at->format('d M Y H:i') }}</td>
<td><details><summary class="text-primary" style="cursor:pointer">Reply</summary><div class="text-wrap mt-2" style="min-width:180px;white-space:pre-wrap">{{ $item->comment ?: 'Awaiting reply' }}</div></details></td>
</tr>
@empty<tr><td colspan="5">No requests yet.</td></tr>@endforelse
</tbody></table></div>

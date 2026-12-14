<x-app-layout>
	<x-slot name="header">Invitations</x-slot>

	<form action="{{ route('admin.invitations.filter') }}" method="POST" class="main-search flex flex-wrap items-end gap-3">
		@csrf
		<label class="flex-1">Recipient email
			<input type="search" class="search-box w-full" name="search" maxlength="255" value="{{ $filters['search'] ?? '' }}" placeholder="Search by email">
		</label>
		<label>Origin
			<select name="origin" class="search-box">
				<option value="">All origins</option>
				@foreach (['hero' => 'Hero', 'signup' => 'Signup'] as $origin => $label)
					<option value="{{ $origin }}" @selected(($filters['origin'] ?? '') === $origin)>{{ $label }}</option>
				@endforeach
			</select>
		</label>
		<label>Status
			<select name="status" class="search-box">
				<option value="">All statuses</option>
				@foreach ($statuses as $status)
					<option @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
				@endforeach
			</select>
		</label>
		<button class="button-submit" type="submit">Filter</button>
		<button class="tg-button-gray" name="clear" value="1" type="submit">Clear</button>
	</form>

	<div class="main-table">
		<table class="table-seance">
			<caption class="bg-white text-left p-3">All dates are UTC. Resending keeps the original expiry. Expired invitations can be replaced for 90 days before they close.</caption>
			<thead>
				<tr>
					<th>Recipient</th><th>Origin</th><th>Status</th>
					<th>Pending XP</th><th>Issued</th><th>Expires</th><th>Accepted</th><th>Actions</th>
				</tr>
			</thead>
			<tbody>
				@forelse ($invitations as $invitation)
					<tr>
						<td>{{ $invitation->email }}</td>
						<td>{{ $invitation->origin === 'signup' ? 'Signup' : 'Hero' }}</td>
						<td>{{ $invitation->invitation_status }}</td>
						<td>{{ $invitation->pending_xp }}</td>
						<td>{{ $invitation->issued_at }}</td>
						<td>{{ $invitation->expires_at }}</td>
						<td>{{ $invitation->accepted_at ?? '—' }}</td>
						<td>
							@if (in_array($invitation->invitation_status, ['Pending', 'Expired'], true))
								<form method="POST" action="{{ route('admin.invitations.resend', $invitation->id) }}">
									@csrf
									@if ($invitation->invitation_status === 'Expired')
										<button class="underline" name="replace" value="1">Send replacement</button>
									@else
										<button class="underline">Resend</button>
									@endif
								</form>
								<form method="POST" action="{{ route('admin.invitations.revoke', $invitation->id) }}"
									  onsubmit="return confirm('Revoke this invitation and disable its replacement link?')">
									@csrf
									<button class="text-red-700 underline">Revoke</button>
								</form>
							@else
								—
							@endif
						</td>
					</tr>
				@empty
					<tr><td colspan="8">No matching invitations.</td></tr>
				@endforelse
			</tbody>
		</table>
	</div>
	{{ $invitations->links() }}
</x-app-layout>

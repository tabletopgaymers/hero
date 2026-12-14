<x-guest-layout>
	<div class="main-content space-y-4">
		<h2 class="text-2xl font-bold text-seance-800">Continue Hero Registration</h2>
		@if (!$available)
			<p>This link is no longer available. <a href="{{ route('sign-in') }}">Sign in to continue</a>.</p>
		@elseif ($conflict)
			<p>Sign out and reopen the link to continue with the intended account.</p>
			<form method="POST" action="{{ route('logout') }}">@csrf <x-primary-button>Sign out</x-primary-button></form>
		@else
			<p>Continue only if you requested this link for your own Hero account.</p>
			<form method="POST">
				@csrf
				<x-primary-button>Sign in and continue</x-primary-button>
			</form>
		@endif
	</div>
</x-guest-layout>

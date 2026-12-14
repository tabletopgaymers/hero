<x-guest-layout>
	<div class="main-content space-y-4">
		<h2 class="text-2xl font-bold text-seance-800">Confirm your email change</h2>
		@if ($owner)
			<p>Confirm this address only if you requested the change.</p>
			<form method="POST">
				@csrf
				<x-primary-button>Confirm new email</x-primary-button>
			</form>
		@else
			<p>Sign in to the Hero account that requested this change, then reopen the link in your email.</p>
			@guest
				<a href="{{ route('sign-in') }}">Sign in</a>
			@else
				<form method="POST" action="{{ route('logout') }}">@csrf <x-primary-button>Sign out</x-primary-button></form>
			@endguest
		@endif
	</div>
</x-guest-layout>

<x-guest-layout>
	<div class="main-content space-y-4">
		<h2 class="text-2xl font-bold text-seance-800">Verify your email</h2>
		@if (auth()->user()->ever_verified === null)
			<p>Your account needs review before we can verify this address. Please contact Tabletop Gaymers for help.</p>
		@else
			@if (auth()->user()->ever_verified)
				<p>Open the link sent to <strong>{{ auth()->user()->email }}</strong> while signed in. If you sign out, use this address and your current password to sign back in.</p>
				<p>Can’t access that inbox? <a class="underline" href="{{ route('profile.change-email-address') }}">Correct your email address</a> with your current password.</p>
			@else
				<p>Request a setup link and choose a new password to finish verifying your email.</p>
			@endif
			@if (session('status') === 'verification-link-sent')
				<p role="status">Check your inbox for the next step.</p>
			@endif
			<form method="POST" action="{{ route('verification.send') }}">
				@csrf
				<x-primary-button>Resend email</x-primary-button>
			</form>
		@endif
		<form method="POST" action="{{ route('logout') }}">
			@csrf
			<button type="submit" class="underline">Sign out</button>
		</form>
	</div>
</x-guest-layout>

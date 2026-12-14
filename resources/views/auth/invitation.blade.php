<x-guest-layout>
	<div class="main-content space-y-4">
		<h2 class="text-2xl font-bold text-seance-800">Your Hero invitation</h2>
		@if (session('status'))
			<p role="status">{{ session('status') }}</p>
		@elseif ($conflict)
			<p>Sign out and reopen your invitation to continue.</p>
			<form method="POST" action="{{ route('logout') }}">@csrf <x-primary-button>Sign out</x-primary-button></form>
		@elseif ($available)
			<p>Choose a new password to verify your email and sign in.</p>
			<form method="POST" class="space-y-4">
				@csrf
				<x-input-label for="password" value="New password"/>
				<x-text-input id="password" name="password" type="password" class="w-full" required autocomplete="new-password"/>
				<x-input-error :messages="$errors->get('password')"/>
				<x-input-label for="password_confirmation" value="Confirm password"/>
				<x-text-input id="password_confirmation" name="password_confirmation" type="password" class="w-full" required autocomplete="new-password"/>
				<x-primary-button>Verify email and sign in</x-primary-button>
			</form>
		@elseif ($replaceable)
			<p>This invitation expired. Request a new link at the original email address.</p>
			<form method="POST" action="{{ route('invitations.replace', request()->route('token'), false) }}">
				@csrf
				<x-primary-button>Send a replacement</x-primary-button>
			</form>
		@else
			<p>This link is no longer available. <a href="{{ route('register') }}">Request an invitation</a> or <a href="{{ route('sign-in') }}">sign in</a>.</p>
		@endif
	</div>
</x-guest-layout>

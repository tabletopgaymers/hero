<x-app-layout>
	<x-slot name="header">
		{{ __('Change Email Address') }}
	</x-slot>

	<div class="main-content">
		<form method="post" action="{{ route('profile.submit-change-email-address') }}">
			@csrf
			@method('post')

			<h2>Changing Your Email Address</h2>
			<p>Stay signed in and open the link we send to your new email address. Confirm the change to resume your quests.</p>

			<div class="mb-4">
				<label for="email" class="field-label field-required">Email Address</label>
				<x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $hero->email)" maxlength="255" required autocomplete="email"/>
				<x-input-error class="error-message" :messages="$errors->get('email')"/>
			</div>

			@unless ($hero->hasVerifiedEmail())
				<p>Confirm your current password to correct the address. Earlier confirmation links will stop working.</p>
				<div class="mb-4">
					<label for="current_password" class="field-label field-required">Current password</label>
					<x-text-input id="current_password" name="current_password" type="password" class="mt-1 block w-full" required autocomplete="current-password"/>
					<x-input-error class="error-message" :messages="$errors->get('current_password')"/>
				</div>
			@endunless
			<x-primary-button>{{ __('Change Email Address') }}</x-primary-button>
			<span class="inline-flex px-2"><a href="{{ url()->previous() }}" class="tg-button-gray">Cancel</a></span>
		</form>
	</div>
</x-app-layout>

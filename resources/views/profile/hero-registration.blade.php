<x-app-layout>
	<x-slot name="header">
		{{ __('Hero Registration') }}
	</x-slot>

	<div class="main-content">
		<p>Complete your profile to earn <strong>{{ \App\Models\Quest::HERO_REGISTRATION_XP }} XP</strong>
			and unlock other quests. You can update this information later from your Profile in the Account menu.</p>
		<form method="POST" action="{{ route('profile.submit-hero-registration') }}">
			@csrf
			@method('post')

			@include('profile.partials.form-public-info')
			@include('profile.partials.form-personal-info')
			@include('profile.partials.form-mailing-address')
			@include('profile.partials.form-volunteer-experience')

			@if (config('app.env') !== 'stage')
				<div class="mb-4">
					<div class="flex items-center">
						<input type="checkbox" id="newsletter_opt_in" name="newsletter_opt_in" value="1" class="mt-8">
						<label for="newsletter_opt_in" class="field-label">Subscribe to our newsletter</label>
					</div>
					<span>Text about what this means.</span>
					<x-input-error :messages="$errors->get('newsletter_opt_in')" class="error-message"/>
				</div>
			@endif

			<x-primary-button>{{ __('Submit Hero Registration') }}</x-primary-button>
		</form>
	</div>

</x-app-layout>

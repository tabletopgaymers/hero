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

			<x-primary-button>{{ __('Submit Hero Registration') }}</x-primary-button>
		</form>
	</div>

</x-app-layout>

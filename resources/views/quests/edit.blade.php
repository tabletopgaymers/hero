<x-app-layout>
	<x-slot name="header">
		{{ __('Edit Quest') }}: {{$quest->title}}
	</x-slot>

	<div class="main-content">
		@if ($quest->staffRouteFor(auth()->user()) === 'quests.edit')
			<nav class="mb-4 flex flex-wrap gap-2" aria-label="Quest management">
				@if (auth()->user()->hasRole('manager'))
					<a href="{{ route('quests.quest-logs', $quest) }}" class="tg-button-orange">View Quest Logs</a>
				@endif
				@unless ($quest->isRibbon())
					<a href="{{ route('quests.duplicate', $quest) }}" class="tg-button-orange">Duplicate Quest</a>
				@endunless
				@unless ($quest->isHeroRegistration() || $quest->isRibbon())
					<a href="{{ route('quests.confirm-delete', $quest) }}" class="tg-button-red">Delete Quest</a>
				@endunless
			</nav>
		@endif

		@if ($errors->any())
			<div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
				<ul>
					@foreach ($errors->all() as $error)
						<li>{{ $error }}</li>
					@endforeach
				</ul>
			</div>
		@endif

		<x-quest-form :quest="$quest" :feedback_types="$feedback_types"/>
	</div>

</x-app-layout>

@props(['preparationId' => null])

@php
	$branch = config('release.branch');
	$branch = $branch === null || $branch === '' ? 'Unavailable' : $branch;
	$revision = config('release.revision') ?: 'Unavailable';
	$short = $revision === 'Unavailable' ? $revision : substr($revision, 0, 7);
	$copy = [
		'Git Repo: tabletopgaymers/hero',
		'Branch: '.$branch,
		'Commit: '.$revision,
		'Short: '.$short,
	];
	if ($preparationId !== null) {
		$copy[] = 'Preparation ID: '.$preparationId;
	}
@endphp

<div class="flex flex-wrap items-center justify-center gap-3 px-3 py-2 text-sm text-seance-100" data-release-footer>
	@if ($preparationId !== null)
		<button type="button" class="underline break-all" data-release-copy="{{ $preparationId }}" aria-label="Copy Preparation ID">
			Preparation ID · {{ $preparationId }}
		</button>
	@endif
	<button type="button" class="underline break-all" data-release-copy="{{ implode("\n", $copy) }}" aria-label="Copy Git version information">
		{{ $branch === 'Unavailable' && $revision === 'Unavailable' ? 'Version unavailable' : $branch.' · '.$short }}
	</button>
	<span class="sr-only" data-release-copy-status role="status"></span>
</div>

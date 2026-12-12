<?php

use Illuminate\Support\Facades\Route;

Route::get('/release-info', function () {
	$headers = ['Cache-Control' => 'no-store'];
	$branch = config('release.branch');
	$revision = config('release.revision');

	if (!is_string($branch) || trim($branch) === ''
		|| !is_string($revision) || !preg_match('/\A(?!0{40}\z)[a-f0-9]{40}\z/', $revision)) {
		return response('', 503, $headers);
	}

	return response()->json([
		'schema_version' => 1,
		'app' => 'hero',
		'environment' => config('app.env'),
		'branch' => $branch,
		'commit' => $revision,
	], headers: $headers);
});

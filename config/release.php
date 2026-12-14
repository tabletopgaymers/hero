<?php

use Illuminate\Support\Env;

$environment = Env::getRepository();
$production = env('APP_ENV', 'production') === 'production';

$release = [
	'branch' => $environment->get('APP_BRANCH'),
	'revision' => $environment->get('APP_REVISION'),
	'preparation_id' => $production ? null : $environment->get('APP_PREPARATION_ID'),
];

if (!$production)
{
	return $release;
}

$path = base_path('.tg-release.json');
$unavailable = ['branch' => null, 'revision' => null, 'preparation_id' => null];
$stat = @lstat($path);

if ($stat === false)
{
	// Distinguish a missing sidecar from one whose metadata cannot be read.
	$entries = @scandir(dirname($path));
	if ($entries === false || in_array(basename($path), $entries, true))
	{
		return $unavailable;
	}

	return $release;
}

// Read only a regular file. lstat also detects a dangling symbolic link.
if (($stat['mode'] & 0170000) !== 0100000 || is_link($path))
{
	return $unavailable;
}

$json = @file_get_contents($path, false, null, 0, 4097);
if ($json === false || strlen($json) > 4096)
{
	return $unavailable;
}

$identity = json_decode($json, true, 2);
// Both permitted keys and values contain no colons, so exactly two colons rules out duplicate keys.
if (!is_array($identity) || count($identity) !== 2 || substr_count($json, ':') !== 2
	|| ($identity['branch'] ?? null) !== 'main'
	|| !is_string($identity['revision'] ?? null)
	|| !preg_match('/\A(?!0{40}\z)[a-f0-9]{40}\z/', $identity['revision']))
{
	return $unavailable;
}

return [
	'branch' => $identity['branch'],
	'revision' => $identity['revision'],
	'preparation_id' => null,
];

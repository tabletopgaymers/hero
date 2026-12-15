<?php

return [

	/*
	|--------------------------------------------------------------------------
	| Third Party Services
	|--------------------------------------------------------------------------
	|
	| This file is for storing the credentials for third party services such
	| as Mailgun, Postmark, AWS and more. This file provides the de facto
	| location for this type of information, allowing packages to have
	| a conventional file to locate the various service credentials.
	|
	*/

	'postmark' => [
		'token' => env('POSTMARK_TOKEN'),
	],

	'ses' => [
		'key' => env('AWS_ACCESS_KEY_ID'),
		'secret' => env('AWS_SECRET_ACCESS_KEY'),
		'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
	],

	'resend' => [
		'key' => env('RESEND_KEY'),
	],

	'slack' => [
		'notifications' => [
			'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
			'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
		],
	],

	'signup' => [
		'origin' => env('HERO_SIGNUP_ORIGIN'),
		'api_enabled' => env('HERO_SIGNUP_API_ENABLED', false),
		'api_key' => env('HERO_SIGNUP_API_KEY'),
		'ribbon_visible' => env('HERO_RIBBON_QUEST_VISIBLE', false),
	],

	'turnstile' => [
		'site_key' => env('TURNSTILE_SITE_KEY'),
		'secret_key' => env('TURNSTILE_SECRET_KEY'),
		'appearance' => env('TURNSTILE_APPEARANCE') === 'always' ? 'always' : 'interaction-only',
	],

];

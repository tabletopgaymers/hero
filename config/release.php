<?php

use Illuminate\Support\Env;

$environment = Env::getRepository();

return [
	'branch' => $environment->get('APP_BRANCH'),
	'revision' => $environment->get('APP_REVISION'),
	'preparation_id' => $environment->get('APP_PREPARATION_ID'),
];

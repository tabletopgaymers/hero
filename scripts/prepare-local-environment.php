<?php

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface;
use Illuminate\Support\Env;

$root = dirname(__DIR__);
$path = $root . '/.env';

if (!is_file($path))
{
	$template = file_get_contents($root . '/.env.example');
	if ($template === false)
	{
		fwrite(STDERR, "Could not read .env.example.\n");
		exit(1);
	}

	$file = @fopen($path, 'xb');
	if ($file !== false)
	{
		$bytesWritten = fwrite($file, $template);
		fclose($file);

		if ($bytesWritten !== strlen($template))
		{
			unlink($path);
			fwrite(STDERR, "Could not initialize .env.\n");
			exit(1);
		}
	}
	elseif (!is_file($path))
	{
		fwrite(STDERR, "Could not create .env.\n");
		exit(1);
	}
}

require $root . '/vendor/autoload.php';

$files = [$path];
$environment = Env::get('APP_ENV');
if (is_string($environment) && $environment !== '' && is_file($path . '.' . $environment))
{
	$files[] = $path . '.' . $environment;
}

foreach ($files as $file)
{
	$contents = @file_get_contents($file);
	if ($contents === false)
	{
		fwrite(STDERR, "Could not read the local environment file.\n");
		exit(1);
	}

	try
	{
		Dotenv::parse($contents);
	}
	catch (ExceptionInterface)
	{
		fwrite(STDERR, "The local environment file has invalid syntax. Check quoting and rerun composer setup.\n");
		exit(1);
	}
}

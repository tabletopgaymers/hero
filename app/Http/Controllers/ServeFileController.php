<?php

namespace App\Http\Controllers;

use App\Models\Quest;
use App\Models\QuestLog;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServeFileController extends Controller
{
	public function serveQuestFile(int $questId, string $filename): BinaryFileResponse
	{
		$this->verifyFilename($filename);
		$path = "quests/{$questId}/{$filename}";
		$file = Quest::findOrFail($questId)->files()->where('path', $path)->firstOrFail();

		return $this->download($path, $file->path, $filename);
	}

	public function serveQuestLogFile(Request $request, int $questId, int $questLogId, string $filename): BinaryFileResponse
	{
		$log = QuestLog::query()->where('quest_id', $questId)->findOrFail($questLogId);
		$user = $request->user();
		abort_unless($user && ((int) $log->user_id === (int) $user->id || $user->hasAnyRole(['manager', 'admin'])), 403);

		$this->verifyFilename($filename);
		$path = "feedback/{$questId}/{$questLogId}/{$filename}";
		$file = $log->files()->where('path', $path)->firstOrFail();

		return $this->download($path, $file->path, $filename);
	}

	private function verifyFilename(string $filename): void
	{
		abort_if(in_array($filename, ['', '.', '..'], true) || str_contains($filename, '/') || str_contains($filename, '\\'), 404);
	}

	private function download(string $path, string $registeredPath, string $filename): BinaryFileResponse
	{
		$root = realpath(storage_path('app/public'));
		abort_unless($registeredPath === $path && $root !== false, 404);
		$expected = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
		abort_unless(realpath($expected) === $expected && is_file($expected) && is_readable($expected), 404);

		return response()->download($expected, $filename, [
			'Content-Type' => 'application/octet-stream',
			'Cache-Control' => 'no-store',
		])->setPrivate();
	}
}

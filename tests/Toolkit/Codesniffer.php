<?php declare(strict_types = 1);

namespace Tests\Toolkit;

final class Codesniffer
{

	/**
	 * @param array<string, mixed> $output
	 * @return array<string, mixed>
	 */
	public static function normalize(array $output): array
	{
		if (!isset($output['files']) || !is_array($output['files'])) {
			return [
				'totals' => ['errors' => 0, 'warnings' => 0],
				'files' => [],
			];
		}

		$normalized = [
			'totals' => [
				'errors' => $output['totals']['errors'] ?? 0,
				'warnings' => $output['totals']['warnings'] ?? 0,
			],
			'files' => [],
		];

		$filePaths = array_keys($output['files']);
		sort($filePaths);
		$fileNameCounts = array_count_values(array_map('basename', $filePaths));
		$fileNameIndexes = [];

		foreach ($filePaths as $filePath) {
			$fileData = $output['files'][$filePath];
			$fileName = basename($filePath);
			$fileKey = $fileName;

			if (($fileNameCounts[$fileName] ?? 0) > 1) {
				$fileNameIndexes[$fileName] = ($fileNameIndexes[$fileName] ?? 0) + 1;
				$fileKey = sprintf('%s#%d', $fileName, $fileNameIndexes[$fileName]);
			}

			$messages = [];

			foreach ($fileData['messages'] ?? [] as $message) {
				$messages[] = [
					'line' => $message['line'],
					'column' => $message['column'],
					'type' => $message['type'],
					'source' => $message['source'],
					'message' => self::sanitizePaths($message['message']),
				];
			}

			usort($messages, static function (array $a, array $b): int {
				return $a['line'] !== $b['line']
					? $a['line'] <=> $b['line']
					: $a['column'] <=> $b['column'];
			});

			$normalized['files'][$fileKey] = [
				'errors' => $fileData['errors'] ?? 0,
				'warnings' => $fileData['warnings'] ?? 0,
				'messages' => $messages,
			];
		}

		return $normalized;
	}

	private static function sanitizePaths(string $message): string
	{
		// Replace absolute paths (like /path/to/file.php) with just the filename
		$message = preg_replace_callback(
			'#/[^\s]+/([^\s/]+\.php)#',
			static fn(array $matches) => $matches[1],
			$message
		) ?? $message;

		// Normalize internal sniff exception line numbers across dependency versions
		return preg_replace(
			'#sniff on line \d+\.#',
			'sniff on line <line>.',
			$message
		) ?? $message;
	}

}

<?php

declare(strict_types=1);

namespace App\Shared\Logging;

/**
 * Lee y parsea los archivos diarios del canal "errors" (storage/logs/errors-AAAA-MM-DD.log)
 * con el formato que espera /bug-report sync (spec: ~/.claude/bug-reporting-autofixing/spec).
 */
final class ErrorLogReader
{
    private const ENTRY_START = '/(?=\[\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2}\])/';

    /**
     * @return list<string> fechas AAAA-MM-DD con log, ordenadas
     */
    public function availableDates(): array
    {
        $dates = array_map(
            static fn (string $file): string => str_replace('errors-', '', basename($file, '.log')),
            $this->files(),
        );
        sort($dates);

        return $dates;
    }

    public function existsFor(string $date): bool
    {
        return is_file($this->pathFor($date));
    }

    /**
     * @param  list<string>  $dates
     * @return list<array<string, mixed>>
     */
    public function entries(array $dates, ?string $search): array
    {
        $entries = [];
        foreach ($dates as $date) {
            $content = (string) file_get_contents($this->pathFor($date));
            foreach ((array) preg_split(self::ENTRY_START, $content, -1, PREG_SPLIT_NO_EMPTY) as $raw) {
                $entries[] = $this->parse((string) $raw);
            }
        }

        if ($search === null || $search === '') {
            return $entries;
        }

        $needle = mb_strtolower($search);

        return array_values(array_filter(
            $entries,
            static fn (array $entry): bool => str_contains(mb_strtolower(implode(' ', [
                $entry['message'], $entry['action'] ?? '', $entry['url'] ?? '',
                $entry['exception_class'] ?? '', (string) json_encode($entry['input'] ?? []),
            ])), $needle),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function parse(string $raw): array
    {
        preg_match('/^\[(\d{4}-\d{2}-\d{2}\s\d{2}:\d{2}:\d{2})\]/', $raw, $timestamp);
        preg_match('/\]\s+(\w+)\.(\w+):/', $raw, $level);
        preg_match('/\w+\.\w+:\s(.+?)(?:\s*\{|\s*$)/m', $raw, $message);

        $context = [];
        if (preg_match('/(\{.*\})\s*$/s', $raw, $json) === 1) {
            $decoded = json_decode($json[1], true);
            $context = is_array($decoded) ? $decoded : [];
        }

        $entry = [
            'timestamp' => $timestamp[1] ?? null,
            'level' => strtoupper($level[2] ?? 'ERROR'),
            'message' => trim($message[1] ?? ''),
        ];
        foreach (['action', 'method', 'url', 'user_id', 'ip', 'input', 'exception_class', 'file', 'trace_short'] as $key) {
            $entry[$key] = $context[$key] ?? null;
        }
        if (isset($context['validation_errors'])) {
            $entry['validation_errors'] = $context['validation_errors'];
        }

        return $entry;
    }

    /**
     * @return list<string>
     */
    private function files(): array
    {
        return glob(storage_path('logs/errors-*.log')) ?: [];
    }

    private function pathFor(string $date): string
    {
        return storage_path("logs/errors-{$date}.log");
    }
}

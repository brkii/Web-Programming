<?php
declare(strict_types=1);

final class Logger
{
    public static function info(string $event, array $context = []): void { self::write('info', $event, $context); }
    public static function error(string $event, array $context = []): void { self::write('error', $event, $context); }
    private static function write(string $level, string $event, array $context): void
    {
        // Callers supply metadata only: never request bodies, passwords or bearer tokens.
        $line = json_encode(['time' => date(DATE_ATOM), 'level' => strtoupper($level), 'event' => $event] + $context,
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if (@file_put_contents(__DIR__ . '/../logs/' . $level . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('PitStop could not write its ' . $level . ' log. Check directory permissions.');
        }
    }
}

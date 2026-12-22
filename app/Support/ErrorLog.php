<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Recent errors from the daily log files, for the admin zone: the same error counted once,
 * with how often and when it last happened and the references visitors may have reported.
 */
class ErrorLog
{
    /** References listed per error, newest first. */
    const REFERENCES = 5;

    /**
     * @return Collection<int, array{level: string, class: ?string, message: string, location: ?string, count: int, last: Carbon, references: string[]}>
     */
    public static function recent()
    {
        $errors = [];
        foreach (self::files() as $file) {
            foreach (File::lines($file) as $line) {
                if (! $entry = self::parse($line)) {
                    continue;
                }
                // the message can contain an ID or a value, so an exception counts by where it was thrown
                $key = $entry['class'] ? $entry['class'].'|'.$entry['location'] : $entry['message'];
                $previous = $errors[$key] ?? ['count' => 0, 'references' => []];
                $errors[$key] = [
                    ...$entry,
                    'count' => $previous['count'] + 1,
                    'references' => array_slice(array_filter([$entry['reference'], ...$previous['references']]), 0, self::REFERENCES),
                ];
            }
        }

        return collect($errors)->map(fn ($error) => Arr::except($error, 'reference'))->sortByDesc('last')->values();
    }

    /**
     * The daily files (laravel-2026-12-22.log), oldest first; the log channel keeps the last 14.
     */
    private static function files()
    {
        $files = glob(Str::replaceLast('.log', '-*.log', config('logging.channels.daily.path'))) ?: [];
        sort($files);

        return $files;
    }

    /**
     * The first line of an error entry; stack traces and lower levels give null.
     */
    private static function parse($line)
    {
        if (! preg_match('/^\[([^\]]+)\] [\w-]+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.*)$/', $line, $m)) {
            return null;
        }
        [, $time, $level, $rest] = $m;
        [$message, $context] = array_pad(explode(' {"', $rest, 2), 2, '');
        $exception = preg_match('/\[object\] \(([\w\\\\]+)\(code: .*? at ([^\s()]+:\d+)\)/', $context, $m) ? $m : null;

        return [
            'level' => $level,
            'class' => $exception ? str_replace('\\\\', '\\', $exception[1]) : null,
            'message' => Str::limit($message, 300),
            'location' => $exception ? Str::after($exception[2], base_path().'/') : null,
            'last' => Carbon::parse($time, config('app.timezone')),
            'reference' => preg_match('/"reference":"(ERR-[0-9A-F]+)"/', $rest, $m) ? $m[1] : null,
        ];
    }
}

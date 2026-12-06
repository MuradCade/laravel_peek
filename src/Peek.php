<?php
namespace Peek;

class Peek
{
    public static string $url = 'http://127.0.0.1:23517/';

    public static function send(string $type, mixed $data, ?string $label = null): void
    {
        $payload = [
            'type'   => $type,
            'label'  => $label,
            'time'   => date('H:i:s'),
            'origin' => self::origin(),
            'data'   => self::normalize($data),
        ];

        $ch = curl_init(self::$url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_PARTIAL_OUTPUT_ON_ERROR),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS     => 300, // never slow the app if Peek is closed
            CURLOPT_NOSIGNAL       => 1,
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }

    public static function normalize(mixed $v, int $depth = 0): mixed
    {
        if ($depth > 6) return '… (max depth)';
        if (is_array($v)) {
            return array_map(fn ($x) => self::normalize($x, $depth + 1), $v);
        }
        if (is_object($v)) {
            if ($v instanceof \Closure) return ['__class' => 'Closure'];
            if ($v instanceof \Throwable) {
                return ['__class' => get_class($v), 'message' => $v->getMessage(),
                        'file' => $v->getFile() . ':' . $v->getLine()];
            }
            if (method_exists($v, 'toArray')) {
                try { $props = $v->toArray(); } catch (\Throwable) { $props = get_object_vars($v); }
            } else {
                $props = [];
                foreach ((array) $v as $k => $val) {
                    $props[preg_replace('/^\0.*\0/', '', (string) $k)] = $val;
                }
            }
            return ['__class' => get_class($v)] + array_map(fn ($x) => self::normalize($x, $depth + 1), $props);
        }
        if (is_resource($v)) return 'resource(' . get_resource_type($v) . ')';
        if (is_float($v) && !is_finite($v)) return (string) $v;
        return $v;
    }

    protected static function origin(): string
    {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $f) {
            if (isset($f['file']) && !str_contains($f['file'], __DIR__)) {
                return basename($f['file']) . ':' . ($f['line'] ?? '?');
            }
        }
        return '';
    }
}

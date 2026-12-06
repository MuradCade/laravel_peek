<?php
use Peek\Peek;

if (!function_exists('peek')) {
    /** Send any values to the Peek app. Returns the first value, so it can be chained. */
    function peek(mixed ...$values): mixed
    {
        foreach ($values as $v) Peek::send('dump', $v);
        return $values[0] ?? null;
    }
}
if (!function_exists('peek_label')) {
    function peek_label(string $label, mixed $value): mixed
    {
        Peek::send('dump', $value, $label);
        return $value;
    }
}
if (!function_exists('peek_trace')) {
    function peek_trace(): void
    {
        $t = array_map(fn ($f) => ($f['class'] ?? '') . ($f['type'] ?? '') . $f['function']
            . ' (' . basename($f['file'] ?? '?') . ':' . ($f['line'] ?? '?') . ')',
            debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS));
        Peek::send('trace', array_slice($t, 1));
    }
}

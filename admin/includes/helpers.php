<?php
/** Shared presentation helpers. Keep data access outside view templates. */
if (!function_exists('adminEscape')) {
    function adminEscape(mixed $value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('adminDate')) {
    function adminDate(?string $value, string $format = 'M d, Y'): string {
        if (!$value) return '—';
        $timestamp = strtotime($value);
        return $timestamp === false ? adminEscape($value) : date($format, $timestamp);
    }
}

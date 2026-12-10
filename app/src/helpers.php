<?php

declare(strict_types=1);

/** Escape a value for HTML output. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Inline SVG icon from the sprite (Lucide icons, ISC license). */
function icon(string $name, string $class = ''): string
{
    $cls = trim('icon ' . $class);
    return '<svg class="' . e($cls) . '" aria-hidden="true" focusable="false"><use href="'
        . e(asset('icons/sprite.svg')) . '#' . e($name) . '"></use></svg>';
}

/** URL of a file in public/assets with a cache-busting version. */
function asset(string $path): string
{
    static $cache = [];
    if (!isset($cache[$path])) {
        $file = dirname(__DIR__) . '/public/assets/' . $path;
        $version = is_file($file) ? (string) filemtime($file) : '1';
        $cache[$path] = '/assets/' . $path . '?v=' . $version;
    }
    return $cache[$path];
}

/** Peso amount for server-rendered text. */
function money(float|int|string|null $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

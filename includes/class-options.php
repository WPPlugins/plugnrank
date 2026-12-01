<?php

declare(strict_types=1);

namespace PlugnRank;

if (! defined('ABSPATH')) {
    exit;
}

final class Options
{
    public static function string(string $name): string
    {
        $value = get_option($name, '');

        return is_string($value) || is_int($value) ? (string) $value : '';
    }

    public static function integer(string $name): int
    {
        $value = get_option($name, 0);

        return is_numeric($value) ? (int) $value : 0;
    }
}

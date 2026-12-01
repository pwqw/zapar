<?php

namespace App\Helpers;

class HexColor
{
    public static function normalize(?string $color): ?string
    {
        if ($color === null || preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i', $color) !== 1) {
            return null;
        }

        return $color;
    }
}

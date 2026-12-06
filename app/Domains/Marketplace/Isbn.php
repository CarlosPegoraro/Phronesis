<?php

namespace App\Domains\Marketplace;

class Isbn
{
    public static function normalize(string $value): string
    {
        return strtoupper(preg_replace('/[\s-]/', '', $value));
    }

    public static function valid(string $value): bool
    {
        $s = self::normalize($value);
        if (preg_match('/^\d{9}[\dX]$/', $s)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += (10 - $i) * ($s[$i] === 'X' ? 10 : (int) $s[$i]);
            }

return $sum % 11 === 0;
        }
        if (preg_match('/^97[89]\d{10}$/', $s)) {
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                $sum += (int) $s[$i] * ($i % 2 ? 3 : 1);
            }

return $sum % 10 === 0;
        }

        return false;
    }

    public static function canonical(string $value): string
    {
        $s = self::normalize($value);
        if (strlen($s) === 13) {
            return $s;
        }
        $base = '978'.substr($s, 0, 9);
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $base[$i] * ($i % 2 ? 3 : 1);
        }

        return $base.((10 - $sum % 10) % 10);
    }
}

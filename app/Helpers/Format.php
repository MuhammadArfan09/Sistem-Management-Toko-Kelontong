<?php

declare(strict_types=1);

namespace App\Helpers;

final class Format
{
    /** Rupiah dari integer, contoh: 150000 => "Rp150.000" */
    public static function rupiah(int|float|string $amount): string
    {
        $amount = (int) round((float) $amount);
        $sign = $amount < 0 ? '-' : '';
        return $sign . 'Rp' . number_format(abs($amount), 0, ',', '.');
    }

    /** Jumlah/stok: 10 => "10", 2.5 => "2,5", 1500 => "1.500" */
    public static function quantity(int|float|string $qty): string
    {
        $s = rtrim(rtrim(number_format((float) $qty, 3, ',', '.'), '0'), ',');
        return $s === '' ? '0' : $s;
    }
}

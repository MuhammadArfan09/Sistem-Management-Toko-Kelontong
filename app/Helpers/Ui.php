<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\View;

/**
 * Potongan HTML kecil yang dipakai ulang di banyak halaman.
 */
final class Ui
{
    private const TONES = [
        'green' => 'bg-green-100 text-green-800',
        'amber' => 'bg-amber-100 text-amber-800',
        'red'   => 'bg-red-100 text-red-800',
        'slate' => 'bg-slate-100 text-slate-700',
    ];

    public static function badge(string $label, string $tone = 'slate'): string
    {
        $cls = self::TONES[$tone] ?? self::TONES['slate'];
        return '<span class="inline-block rounded-full px-2.5 py-1 text-xs font-medium ' . $cls . '">'
            . View::e($label) . '</span>';
    }

    /** $status: available | low | out */
    public static function stockBadge(string $status): string
    {
        return match ($status) {
            'out' => self::badge('Habis', 'red'),
            'low' => self::badge('Stok rendah', 'amber'),
            default => self::badge('Tersedia', 'green'),
        };
    }

    /** Navigasi halaman sederhana; $query = filter yang dipertahankan di tautan. */
    public static function pagination(int $page, int $pages, array $query, string $path): string
    {
        if ($pages <= 1) {
            return '';
        }
        $query = array_filter($query, fn ($v) => $v !== '' && $v !== null);
        $link = fn (int $p) => View::e($path . '?' . http_build_query($query + ['page' => $p]));
        $btn = 'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-50';
        $off = 'rounded-lg border border-slate-200 bg-slate-50 px-4 py-2 text-sm text-slate-400';

        $prev = $page > 1 ? '<a class="' . $btn . '" href="' . $link($page - 1) . '">Sebelumnya</a>'
                          : '<span class="' . $off . '">Sebelumnya</span>';
        $next = $page < $pages ? '<a class="' . $btn . '" href="' . $link($page + 1) . '">Berikutnya</a>'
                               : '<span class="' . $off . '">Berikutnya</span>';

        return '<nav class="mt-4 flex items-center justify-between gap-3" aria-label="Halaman">'
            . $prev
            . '<span class="text-sm text-slate-600">Halaman ' . $page . ' dari ' . $pages . '</span>'
            . $next . '</nav>';
    }
}

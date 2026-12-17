<?php

declare(strict_types=1);

namespace App\Repositories;

class SettingsRepository
{
    public function __construct(private SheetsRepository $sheets)
    {
    }

    /** @return array<string,string> setting_key => setting_value */
    public function all(): array
    {
        $out = [];
        foreach ($this->sheets->getSheetRows('Settings') as $r) {
            if (($r['setting_key'] ?? '') !== '') {
                $out[$r['setting_key']] = $r['setting_value'];
            }
        }
        return $out;
    }
}

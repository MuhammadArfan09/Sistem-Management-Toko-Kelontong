<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Data masukan tidak valid. `errors` = ['nama_field' => 'pesan'];
 * kunci '_' dipakai untuk pesan umum yang tidak terkait satu kolom.
 */
final class ValidationException extends RuntimeException
{
    /** @param array<string,string> $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }
}

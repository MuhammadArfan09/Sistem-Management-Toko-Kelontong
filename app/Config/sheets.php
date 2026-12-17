<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'spreadsheet_id'   => Env::get('GOOGLE_SPREADSHEET_ID', ''),
    'credentials_path' => Env::get('GOOGLE_CREDENTIALS_PATH', ''),
    'application_name' => Env::get('GOOGLE_APPLICATION_NAME', 'Toko Sembako'),
    'scopes'           => ['https://www.googleapis.com/auth/spreadsheets'],
];

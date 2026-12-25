<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'spreadsheet_id'   => Env::get('GOOGLE_SPREADSHEET_ID', ''),
    'credentials_path' => Env::get('GOOGLE_CREDENTIALS_PATH', ''),
    'credentials_base64' => Env::get('GOOGLE_CREDENTIALS_BASE64', ''),
    'application_name' => Env::get('GOOGLE_APPLICATION_NAME', 'Toko Sembako'),
    'scopes'           => ['https://www.googleapis.com/auth/spreadsheets'],
];

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Helpers\Response;

final class HomeController
{
    public function index(): void
    {
        Response::redirect(Session::user() !== null ? '/dashboard' : '/login');
    }
}

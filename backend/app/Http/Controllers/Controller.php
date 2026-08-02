<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    /**
     * Menyediakan $this->authorize() bagi seluruh controller, sehingga
     * pemeriksaan hak akses cukup ditulis sekali di dalam policy.
     */
    use AuthorizesRequests;
}

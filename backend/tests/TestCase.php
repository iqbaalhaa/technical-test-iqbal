<?php

declare(strict_types=1);

namespace Tests;

use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Peran dan hak akses ditanam sebelum tiap pengujian yang menyentuh
     * basis data, sebab hampir seluruh alur bergantung padanya.
     *
     * Kedua properti ini hanya berlaku pada kelas yang memakai
     * RefreshDatabase, sehingga pengujian unit tidak terpengaruh.
     */
    protected bool $seed = true;

    protected string $seeder = RolePermissionSeeder::class;
}

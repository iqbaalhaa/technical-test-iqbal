<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Peran dibaca dari relasi yang sudah dimuat pemanggilnya, sehingga
        // menampilkan sebuah daftar tidak memicu satu kueri per baris.
        $role = $this->relationLoaded('roles') ? $this->primaryRole() : null;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'institution' => $this->institution,
            'phone' => $this->phone,
            'role' => $role?->value,
            'role_label' => $role?->label(),
            // Daftar hak akses hanya disertakan bila relasinya memang sudah
            // dimuat. Tanpa penjagaan ini, menampilkan satu halaman berisi
            // lima belas pengguna diam-diam menghasilkan puluhan kueri
            // tambahan hanya untuk kolom yang tidak dipakai layar daftar.
            'permissions' => $this->when(
                $this->relationLoaded('roles') && $this->relationLoaded('permissions'),
                fn () => $this->getAllPermissions()->pluck('name')->values(),
            ),
            'created_at' => $this->created_at,
        ];
    }
}

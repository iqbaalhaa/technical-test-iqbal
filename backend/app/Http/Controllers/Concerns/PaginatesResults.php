<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Dua cara memenggal halaman, dipilih lewat parameter `mode`.
 *
 * Bawaannya memakai penomoran halaman biasa karena antarmuka membutuhkan
 * jumlah total dan nomor halaman. Kelemahannya, OFFSET harus melewati
 * seluruh baris sebelum halaman yang diminta: pada 10.000 permohonan,
 * membuka halaman 660 membuat PostgreSQL membaca 9.915 baris hanya untuk
 * mengembalikan 15. Beban itu tumbuh sebanding kedalaman halaman.
 *
 * Mode `cursor` memakai keyset, yaitu menyaring berdasarkan kunci baris
 * terakhir yang sudah dilihat. Waktunya tetap sama berapa pun dalamnya
 * halaman, dan tidak menjalankan COUNT(*) di setiap permintaan. Cocok untuk
 * penelusuran berurutan maupun penarikan data dalam jumlah besar.
 */
trait PaginatesResults
{
    private const MAX_PER_PAGE = 100;

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return LengthAwarePaginator<int, TModel>|CursorPaginator<int, TModel>
     */
    protected function paginated(Request $request, Builder $query): LengthAwarePaginator|CursorPaginator
    {
        $perPage = min(max($request->integer('per_page', 15), 1), self::MAX_PER_PAGE);

        if ($request->string('mode')->value() === 'cursor') {
            return $query->cursorPaginate($perPage)->withQueryString();
        }

        return $query->paginate(perPage: $perPage, page: $request->integer('page', 1))->withQueryString();
    }
}

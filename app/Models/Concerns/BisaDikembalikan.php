<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** AB-14: data yang dihapus hanya ditandai, dan masih bisa dikembalikan selama 30 hari. Dipakai bersama SoftDeletes. */
trait BisaDikembalikan
{
    public static function hariSimpan(): int
    {
        return 30;
    }

    #[Scope]
    protected function terhapus(Builder $query): void
    {
        $query->onlyTrashed()->where('deleted_at', '>', now()->subDays(self::hariSimpan()));
    }

    /** Dipakai perintah model:prune, yang menghapus permanen. */
    #[Scope]
    protected function lewatMasaSimpan(Builder $query): void
    {
        $query->onlyTrashed()->where('deleted_at', '<=', now()->subDays(self::hariSimpan()));
    }

    /** Sisa hari sebelum tidak bisa dikembalikan lagi. */
    public function sisaHari(): int
    {
        return max(0, (int) ceil(now()->diffInDays($this->deleted_at->addDays(self::hariSimpan()))));
    }
}

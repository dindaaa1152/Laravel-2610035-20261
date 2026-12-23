<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'no_faktur',
    'tanggal_masuk',
    'supplier_id',
    'user_id',
    'total_item',
    'total_harga',
    'keterangan',
])]
class BarangMasuk extends Model
{
    protected $table = 'barang_masuk';

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date:Y-m-d',
            'total_item' => 'integer',
            'total_harga' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_masuk_id');
    }
}
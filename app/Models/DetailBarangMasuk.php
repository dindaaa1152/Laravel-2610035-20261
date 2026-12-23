<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'barang_masuk_id',
    'produk_id',
    'jumlah',
    'harga_beli',
    'subtotal',
])]
class DetailBarangMasuk extends Model
{
    protected $table = 'detail_barang_masuk';

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_beli' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class, 'barang_masuk_id');
    }

    public function produk(): BelongsTo
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
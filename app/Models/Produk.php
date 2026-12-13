<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'kode_produk',
    'nama_produk',
    'kategori_id',
    'satuan_id',
    'harga_beli',
    'harga_jual',
    'gambar_produk',
    'deskripsi',
])]
class Produk extends Model
{
    protected $table = 'produk';

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function stokProduk(): HasOne
    {
        return $this->hasOne(StokProduk::class, 'produk_id');
    }
}
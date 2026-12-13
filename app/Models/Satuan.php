<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_satuan'])]
class Satuan extends Model
{
    protected $table = 'satuan';

    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class, 'satuan_id');
    }
}
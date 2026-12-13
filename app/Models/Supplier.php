<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode_supplier', 'nama_supplier', 'nama_kontak', 'no_hp', 'email', 'alamat'])]
class Supplier extends Model
{
    protected $table = 'supplier';
}
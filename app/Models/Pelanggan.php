<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kode_pelanggan', 'nama_pelanggan', 'no_hp', 'email', 'alamat'])]
class Pelanggan extends Model
{
    protected $table = 'pelanggan';
}
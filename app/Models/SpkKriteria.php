<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkKriteria extends Model
{
    protected $table = 'spk_kriterias';
    protected $fillable = ['kode', 'nama', 'bobot', 'sifat'];
}

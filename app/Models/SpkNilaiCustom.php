<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkNilaiCustom extends Model
{
    protected $table = 'spk_nilai_customs';
    protected $fillable = ['santri_id', 'kriteria_id', 'nilai'];
}

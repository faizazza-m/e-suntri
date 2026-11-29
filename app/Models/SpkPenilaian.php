<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpkPenilaian extends Model
{
    protected $table = 'spk_penilaians';
    protected $fillable = [
        'santri_id',
        'c1_nilai',
        'c2_nilai',
        'c3_nilai',
        'c4_nilai',
        'c5_nilai',
        'c6_nilai',
        'c7_nilai',
        'periode'
    ];

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }
}

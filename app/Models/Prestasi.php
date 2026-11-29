<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prestasi extends Model
{
    protected $table = 'prestasi';
    protected $fillable = [
        'santri_id', 'nama_lomba', 'tingkat', 'peringkat', 'tahun', 'keterangan', 'bukti_foto'
    ];

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }
}

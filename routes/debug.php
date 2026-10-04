<?php

use Illuminate\Support\Facades\Route;

Route::get('/debug-santri', function() {
    $santris = \App\Models\Santri::whereIn('nama', [
        'Arkaan Musliim Icti', 
        'Muhammad Azam', 
        'Ibnu Rusdi Ademar', 
        'Muhammad Khalifah Akhyar'
    ])->get(['id', 'nama', 'kelas_id', 'halaqoh_id', 'status']);
    
    return $santris;
});

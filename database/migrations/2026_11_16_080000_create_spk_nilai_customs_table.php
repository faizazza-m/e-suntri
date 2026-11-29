<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nilai santri untuk kriteria SPK tambahan (di luar C1-C7 bawaan).
     */
    public function up(): void
    {
        Schema::create('spk_nilai_customs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santri')->cascadeOnDelete();
            $table->foreignId('kriteria_id')->constrained('spk_kriterias')->cascadeOnDelete();
            $table->float('nilai')->default(0);
            $table->timestamps();
            $table->unique(['santri_id', 'kriteria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spk_nilai_customs');
    }
};

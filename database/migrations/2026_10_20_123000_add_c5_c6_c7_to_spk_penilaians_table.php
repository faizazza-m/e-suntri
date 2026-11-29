<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('spk_penilaians', function (Blueprint $table) {
            $table->float('c5_nilai')->nullable()->after('c4_nilai');
            $table->float('c6_nilai')->nullable()->after('c5_nilai');
            $table->float('c7_nilai')->nullable()->after('c6_nilai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('spk_penilaians', function (Blueprint $table) {
            $table->dropColumn(['c5_nilai', 'c6_nilai', 'c7_nilai']);
        });
    }
};

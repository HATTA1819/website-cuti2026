<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            // Isian manual pegawai untuk Formulir Permohonan Cuti (PDF): mulai dinas, alamat, pengganti, dll.
            $table->json('data_formulir')->nullable()->after('pengganti');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn('data_formulir');
        });
    }
};

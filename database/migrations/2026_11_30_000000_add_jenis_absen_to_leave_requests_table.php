<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->string('jenis_pengajuan')->default('Cuti')->after('divisi'); // Izin / Cuti
            $table->string('kategori')->nullable()->after('jenis_pengajuan');
            $table->unsignedTinyInteger('kode_absen')->nullable()->after('kategori');
            $table->string('jenis_absen')->nullable()->after('kode_absen');
        });
    }

    public function down(): void
    {
        Schema::table('leave_requests', function (Blueprint $table) {
            $table->dropColumn(['jenis_pengajuan', 'kategori', 'kode_absen', 'jenis_absen']);
        });
    }
};

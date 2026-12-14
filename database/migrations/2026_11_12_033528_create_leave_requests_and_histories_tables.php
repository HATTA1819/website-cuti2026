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
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nip');
            $table->string('nama_pegawai');
            $table->string('divisi')->nullable();
            $table->string('jenis_cuti')->default('Cuti Tahunan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->integer('jumlah_hari');
            $table->text('alasan');
            $table->string('pengganti')->nullable();
            $table->string('status')->default('Pending'); // Pending, Disetujui, Ditolak, Dibatalkan
            $table->string('disetujui_oleh')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leave_request_id')->constrained()->cascadeOnDelete();
            $table->string('request_code');
            $table->string('aksi'); // Diajukan, Disetujui, Ditolak, Ditolak Otomatis, Dibatalkan
            $table->string('status_lama')->nullable();
            $table->string('status_baru');
            $table->string('diubah_oleh');
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('leave_histories');
        Schema::dropIfExists('leave_requests');
    }
};

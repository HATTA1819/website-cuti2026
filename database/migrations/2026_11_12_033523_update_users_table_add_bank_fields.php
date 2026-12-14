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
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip')->nullable()->unique()->after('id');
            $table->string('role')->default('pegawai')->after('password'); // pegawai, admin1, superadmin
            $table->string('jabatan')->nullable()->after('role');
            $table->string('divisi')->nullable()->after('jabatan');
            $table->string('telepon')->nullable()->after('divisi');
            $table->integer('kuota_cuti')->default(12)->after('telepon');
            $table->integer('cuti_terpakai')->default(0)->after('kuota_cuti');
            $table->integer('sisa_cuti')->default(12)->after('cuti_terpakai');
            $table->boolean('status_aktif')->default(true)->after('sisa_cuti');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'nip',
                'role',
                'jabatan',
                'divisi',
                'telepon',
                'kuota_cuti',
                'cuti_terpakai',
                'sisa_cuti',
                'status_aktif',
            ]);
        });
    }
};

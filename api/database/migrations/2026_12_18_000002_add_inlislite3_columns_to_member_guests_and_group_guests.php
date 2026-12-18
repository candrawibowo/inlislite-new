<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_guests', function (Blueprint $table) {
            if (! Schema::hasColumn('member_guests', 'NoPengunjung')) {
                $table->string('NoPengunjung', 64)->nullable();
                $table->string('JenisAnggota', 100)->nullable();
                $table->string('JenisKelamin', 32)->nullable();
                $table->string('Alamat', 255)->nullable();
                $table->string('LocationLibraryName', 150)->nullable();
                $table->index(['VisitorType', 'VisitedAt'], 'idx_member_guests_type_visited');
            }
        });

        if (! Schema::hasTable('group_guests')) {
            Schema::create('group_guests', function (Blueprint $table) {
                $table->id('ID');
                $table->string('NoPengunjung', 64)->index();
                $table->string('NamaKetua', 150);
                $table->string('AsalInstansi', 200);
                $table->unsignedInteger('CountPersonel')->default(1);
                $table->string('Location', 150)->default('Ruang Layanan Utama');
                $table->string('LocationLibraryName', 150)->default('Perpustakaan Pusat Penelitian Kelapa Sawit');
                $table->string('Purpose', 255)->default('Kunjungan Rombongan');
                $table->string('TeleponKetua', 60)->nullable();
                $table->string('AlamatInstansi', 255)->nullable();
                $table->timestamp('VisitedAt')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('group_guests');

        Schema::table('member_guests', function (Blueprint $table) {
            $cols = ['NoPengunjung', 'JenisAnggota', 'JenisKelamin', 'Alamat', 'LocationLibraryName'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('member_guests', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

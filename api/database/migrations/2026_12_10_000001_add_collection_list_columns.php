<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            if (! Schema::hasColumn('collections', 'TanggalPengadaan')) {
                $table->date('TanggalPengadaan')->nullable()->after('NoInduk');
            }
            if (! Schema::hasColumn('collections', 'MediaName')) {
                $table->string('MediaName', 100)->default('Buku')->after('Catalog_id');
            }
            if (! Schema::hasColumn('collections', 'SourceName')) {
                $table->string('SourceName', 100)->default('Pembelian')->after('MediaName');
            }
            if (! Schema::hasColumn('collections', 'CategoryName')) {
                $table->string('CategoryName', 100)->default('Koleksi Umum')->after('SourceName');
            }
            if (! Schema::hasColumn('collections', 'RuleName')) {
                $table->string('RuleName', 100)->default('Dapat dipinjam')->after('CategoryName');
            }
            if (! Schema::hasColumn('collections', 'LocationLibraryName')) {
                $table->string('LocationLibraryName', 120)->default('Pusat')->after('RuleName');
            }
            if (! Schema::hasColumn('collections', 'LocationName')) {
                $table->string('LocationName', 120)->default('Ruang Layanan Utama')->after('LocationLibraryName');
            }
            if (! Schema::hasColumn('collections', 'IsOPAC')) {
                $table->boolean('IsOPAC')->default(true)->after('LocationName');
            }
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            foreach (['IsOPAC', 'LocationName', 'LocationLibraryName', 'RuleName', 'CategoryName', 'SourceName', 'MediaName', 'TanggalPengadaan'] as $col) {
                if (Schema::hasColumn('collections', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

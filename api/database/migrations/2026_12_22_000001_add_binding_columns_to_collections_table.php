<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('collections')) {
            return;
        }

        Schema::table('collections', function (Blueprint $table) {
            if (! Schema::hasColumn('collections', 'IDJILID')) {
                $table->string('IDJILID', 32)->nullable()->index();
            }
            if (! Schema::hasColumn('collections', 'TahunJilid')) {
                $table->string('TahunJilid', 8)->nullable();
            }
            if (! Schema::hasColumn('collections', 'NOMORPANGGILJILID')) {
                $table->string('NOMORPANGGILJILID', 120)->nullable()->index();
            }
            if (! Schema::hasColumn('collections', 'TGLENTRYJILID')) {
                $table->timestamp('TGLENTRYJILID')->nullable();
            }
            if (! Schema::hasColumn('collections', 'JILIDCREATEBY')) {
                $table->string('JILIDCREATEBY', 120)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('collections')) {
            return;
        }

        Schema::table('collections', function (Blueprint $table) {
            $cols = [];
            foreach (['IDJILID', 'TahunJilid', 'NOMORPANGGILJILID', 'TGLENTRYJILID', 'JILIDCREATEBY'] as $col) {
                if (Schema::hasColumn('collections', $col)) {
                    $cols[] = $col;
                }
            }
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

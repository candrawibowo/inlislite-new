<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bacaditempat', function (Blueprint $table) {
            if (! Schema::hasColumn('bacaditempat', 'NoPengunjung')) {
                $table->unsignedBigInteger('Member_id')->nullable()->index();
                $table->string('NoPengunjung', 64)->nullable()->index();
                $table->string('VisitorName', 150)->nullable();
                $table->string('LocationLibraryName', 150)->nullable();
                $table->index(['ReturnedAt', 'ReadAt'], 'idx_bacaditempat_return_read');
            }
        });
    }

    public function down(): void
    {
        Schema::table('bacaditempat', function (Blueprint $table) {
            $cols = ['Member_id', 'NoPengunjung', 'VisitorName', 'LocationLibraryName'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('bacaditempat', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

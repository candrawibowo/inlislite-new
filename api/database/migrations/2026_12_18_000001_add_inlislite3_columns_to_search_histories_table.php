<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            if (! Schema::hasColumn('search_histories', 'UserId')) {
                $table->string('UserId', 100)->nullable();
                $table->string('JenisBahan', 120)->nullable();
                $table->string('Bahasa', 100)->nullable();
                $table->string('BentukKarya', 120)->nullable();
                $table->string('TargetPembaca', 120)->nullable();
                $table->string('SearchUrl', 500)->nullable();
                $table->index(['Channel', 'SearchMode', 'SearchedAt'], 'idx_search_histories_channel_mode_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('search_histories', function (Blueprint $table) {
            $cols = ['UserId', 'JenisBahan', 'Bahasa', 'BentukKarya', 'TargetPembaca', 'SearchUrl'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('search_histories', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

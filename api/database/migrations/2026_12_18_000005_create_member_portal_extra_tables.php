<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('member_favorites')) {
            Schema::create('member_favorites', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Member_id')->index();
                $table->unsignedBigInteger('Catalog_id')->index();
                $table->timestamp('CreateDate')->nullable();
                $table->unique(['Member_id', 'Catalog_id'], 'member_favorites_unique');
            });
        }

        if (! Schema::hasTable('acquisition_proposals')) {
            Schema::create('acquisition_proposals', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Member_id')->index();
                $table->string('MemberNo', 50)->nullable();
                $table->string('WorksheetName', 80)->nullable();
                $table->string('Title', 255);
                $table->string('Author', 255)->nullable();
                $table->string('Publisher', 120)->nullable();
                $table->string('PublishLocation', 120)->nullable();
                $table->string('PublishYear', 20)->nullable();
                $table->text('Comments')->nullable();
                $table->string('Status', 40)->default('USULAN');
                $table->timestamp('CreateDate')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('acquisition_proposals');
        Schema::dropIfExists('member_favorites');
    }
};

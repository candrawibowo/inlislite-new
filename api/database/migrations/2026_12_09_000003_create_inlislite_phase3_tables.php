<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bacaditempat')) {
            Schema::create('bacaditempat', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Collection_id')->index();
                $table->string('MemberNo', 50)->nullable();
                $table->string('LocationName', 120)->default('Ruang Baca Umum');
                $table->timestamp('ReadAt');
                $table->timestamp('ReturnedAt')->nullable();
            });
        }

        if (! Schema::hasTable('master_loker')) {
            Schema::create('master_loker', function (Blueprint $table) {
                $table->id('ID');
                $table->string('Code', 32)->unique();
                $table->string('Name', 100);
                $table->string('Status', 32)->default('AVAILABLE'); // AVAILABLE, OCCUPIED, MAINTENANCE
            });
        }

        if (! Schema::hasTable('loker_transaksi')) {
            Schema::create('loker_transaksi', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Locker_id')->index();
                $table->string('MemberNo', 50);
                $table->string('MemberName', 150);
                $table->timestamp('CheckedInAt');
                $table->timestamp('CheckedOutAt')->nullable();
                $table->string('Notes')->nullable();
            });
        }

        if (! Schema::hasTable('deposit_transactions')) {
            Schema::create('deposit_transactions', function (Blueprint $table) {
                $table->id('ID');
                $table->string('LetterNo', 64)->unique();
                $table->string('ThankYouLetterNo', 64)->unique();
                $table->string('PublisherName');
                $table->string('Title');
                $table->string('Author')->nullable();
                $table->string('ISBN', 64)->nullable();
                $table->string('DepositType', 32)->default('KARYA_CETAK'); // KARYA_CETAK, KARYA_REKAM
                $table->unsignedInteger('Copies')->default(2);
                $table->timestamp('ReceivedAt');
                $table->string('Notes')->nullable();
            });
        }

        if (! Schema::hasTable('surveys')) {
            Schema::create('surveys', function (Blueprint $table) {
                $table->id('ID');
                $table->string('Title');
                $table->string('Description')->nullable();
                $table->boolean('IsActive')->default(true);
                $table->timestamp('CreateDate')->nullable();
            });
        }

        if (! Schema::hasTable('survey_responses')) {
            Schema::create('survey_responses', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Survey_id')->index();
                $table->string('RespondentName', 120)->default('Pemustaka');
                $table->unsignedTinyInteger('Rating'); // 1..5
                $table->string('Comment', 500)->nullable();
                $table->timestamp('CreateDate')->nullable();
            });
        }

        if (! Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id('ID');
                $table->string('Group', 64)->index();
                $table->string('Key', 100)->unique();
                $table->string('Value', 500)->nullable();
                $table->string('Label', 150);
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        // Deepening Phase 1: Bookings & Stock Opname
        if (! Schema::hasTable('collection_bookings')) {
            Schema::create('collection_bookings', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Member_id')->index();
                $table->unsignedBigInteger('Collection_id')->index();
                $table->timestamp('BookedAt');
                $table->timestamp('ExpiresAt');
                $table->string('Status', 32)->default('PENDING')->index(); // PENDING, FULFILLED, CANCELLED
            });
        }

        if (! Schema::hasTable('stock_opnames')) {
            Schema::create('stock_opnames', function (Blueprint $table) {
                $table->id('ID');
                $table->string('SessionCode', 64)->unique();
                $table->string('Name');
                $table->timestamp('StartedAt');
                $table->timestamp('CompletedAt')->nullable();
                $table->string('Status', 32)->default('OPEN'); // OPEN, CLOSED
            });
        }

        if (! Schema::hasTable('stock_opname_items')) {
            Schema::create('stock_opname_items', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('StockOpname_id')->index();
                $table->unsignedBigInteger('Collection_id')->index();
                $table->timestamp('ScannedAt');
                $table->string('Condition', 32)->default('BAIK'); // BAIK, RUSAK
                $table->unique(['StockOpname_id', 'Collection_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');
        Schema::dropIfExists('collection_bookings');
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('surveys');
        Schema::dropIfExists('deposit_transactions');
        Schema::dropIfExists('loker_transaksi');
        Schema::dropIfExists('master_loker');
        Schema::dropIfExists('bacaditempat');
    }
};

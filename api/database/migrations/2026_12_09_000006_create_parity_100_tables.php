<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('master_references')) {
            Schema::create('master_references', function (Blueprint $table) {
                $table->id();
                $table->string('category', 64)->index();
                $table->string('code', 64);
                $table->string('name', 200);
                $table->json('meta')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['category', 'code']);
            });
        }

        if (! Schema::hasTable('collection_transfers')) {
            Schema::create('collection_transfers', function (Blueprint $table) {
                $table->id('ID');
                $table->string('TransferCode', 64)->unique();
                $table->unsignedBigInteger('Collection_id')->index();
                $table->string('FromLocation', 120);
                $table->string('ToLocation', 120);
                $table->string('Status', 32)->default('IN_TRANSIT')->index(); // IN_TRANSIT, RECEIVED, CANCELLED
                $table->string('SentBy', 120)->nullable();
                $table->timestamp('SentAt');
                $table->string('ReceivedBy', 120)->nullable();
                $table->timestamp('ReceivedAt')->nullable();
                $table->string('Notes')->nullable();
            });
        }

        if (! Schema::hasTable('search_histories')) {
            Schema::create('search_histories', function (Blueprint $table) {
                $table->id('ID');
                $table->string('Channel', 32)->default('OPAC')->index(); // OPAC, LKD, ARTICLE
                $table->string('SearchMode', 32)->default('SIMPLE'); // SIMPLE, ADVANCED, BROWSE
                $table->string('QueryText', 255);
                $table->unsignedInteger('ResultCount')->default(0);
                $table->string('IpAddress', 64)->nullable();
                $table->timestamp('SearchedAt');
            });
        }

        if (! Schema::hasTable('sms_logs')) {
            Schema::create('sms_logs', function (Blueprint $table) {
                $table->id('ID');
                $table->string('RecipientPhone', 64);
                $table->string('MemberNo', 50)->nullable()->index();
                $table->string('Category', 32)->default('MANUAL'); // MANUAL, JATUH_TEMPO, BELUM_JATUH_TEMPO
                $table->string('Message', 500);
                $table->string('Status', 32)->default('SENT'); // SENT, QUEUED, FAILED
                $table->timestamp('SentAt');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('collection_transfers');
        Schema::dropIfExists('master_references');
    }
};

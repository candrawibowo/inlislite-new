<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('member_guests')) {
            Schema::create('member_guests', function (Blueprint $table) {
                $table->id('ID');
                $table->string('MemberNo', 50)->nullable()->index();
                $table->string('VisitorName', 150);
                $table->string('VisitorType', 32)->default('ANGGOTA'); // ANGGOTA, UMUM
                $table->string('Purpose', 150)->default('Membaca / Riset');
                $table->string('Location', 120)->default('Ruang Layanan Utama');
                $table->timestamp('VisitedAt');
            });
        }

        if (! Schema::hasTable('member_donations')) {
            Schema::create('member_donations', function (Blueprint $table) {
                $table->id('ID');
                $table->string('MemberNo', 50)->nullable();
                $table->string('DonorName', 150);
                $table->string('ItemTitle');
                $table->unsignedInteger('Quantity')->default(1);
                $table->string('Notes')->nullable();
                $table->timestamp('DonatedAt');
            });
        }

        if (! Schema::hasTable('serial_cardex')) {
            Schema::create('serial_cardex', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Catalog_id')->nullable()->index();
                $table->string('SerialTitle');
                $table->string('ISSN', 64)->nullable();
                $table->string('Volume', 32)->nullable();
                $table->string('IssueNumber', 32)->nullable();
                $table->date('PublishDate')->nullable();
                $table->timestamp('ReceivedAt');
                $table->boolean('IsBound')->default(false);
                $table->string('BindingCode', 64)->nullable();
            });
        }

        if (! Schema::hasTable('catalog_articles')) {
            Schema::create('catalog_articles', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Catalog_id')->nullable()->index();
                $table->string('Title');
                $table->string('Author')->nullable();
                $table->string('Subject')->nullable();
                $table->string('Pages', 32)->nullable();
                $table->string('PublishYear', 16)->nullable();
                $table->text('Abstract')->nullable();
                $table->timestamp('CreateDate')->nullable();
            });
        }

        if (! Schema::hasTable('survey_questions')) {
            Schema::create('survey_questions', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Survey_id')->index();
                $table->string('QuestionText', 500);
                $table->string('QuestionType', 32)->default('RATING'); // RATING, CHOICE, TEXT
                $table->json('Options')->nullable();
                $table->unsignedInteger('SortOrder')->default(1);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_questions');
        Schema::dropIfExists('catalog_articles');
        Schema::dropIfExists('serial_cardex');
        Schema::dropIfExists('member_donations');
        Schema::dropIfExists('member_guests');
    }
};

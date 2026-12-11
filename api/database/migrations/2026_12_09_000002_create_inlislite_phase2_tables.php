<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('catalogs')) {
            Schema::create('catalogs', function (Blueprint $table) {
                $table->id('ID');
                $table->string('ControlNumber', 64)->unique();
                $table->string('BIBID', 64)->unique();
                $table->string('Title');
                $table->string('Author')->nullable();
                $table->string('Publisher')->nullable();
                $table->string('PublishLocation', 120)->nullable();
                $table->string('PublishYear', 16)->nullable();
                $table->string('ISBN', 64)->nullable();
                $table->string('Subject')->nullable();
                $table->string('DeweyNo', 64)->nullable();
                $table->string('CallNumber', 100)->nullable();
                $table->unsignedInteger('Worksheet_id')->default(1);
                $table->string('WorkflowStatus', 32)->default('AKUISISI_DRAFT')->index();
                $table->boolean('IsOPAC')->default(false);
                $table->string('CoverURL')->nullable();
                $table->json('MarcTags')->nullable();
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('koleksi_usulan')) {
            Schema::create('koleksi_usulan', function (Blueprint $table) {
                $table->id('ID');
                $table->string('Title');
                $table->string('Author')->nullable();
                $table->string('Publisher')->nullable();
                $table->string('PublishYear', 16)->nullable();
                $table->string('ISBN', 64)->nullable();
                $table->string('ProposedBy', 120)->default('Pustakawan');
                $table->unsignedInteger('CopiesRequested')->default(1);
                $table->string('Status', 32)->default('PENDING')->index(); // PENDING, APPROVED, REJECTED, ACQUIRED
                $table->string('Notes')->nullable();
                $table->unsignedBigInteger('Catalog_id')->nullable()->index();
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('catalogfiles')) {
            Schema::create('catalogfiles', function (Blueprint $table) {
                $table->id('ID');
                $table->unsignedBigInteger('Catalog_id')->index();
                $table->string('FileName');
                $table->string('FileURL');
                $table->string('FileType', 64)->default('PDF');
                $table->unsignedBigInteger('FileSize')->default(0);
                $table->boolean('IsPublish')->default(true);
                $table->timestamp('CreateDate')->nullable();
            });
        }

        Schema::table('collections', function (Blueprint $table) {
            if (! Schema::hasColumn('collections', 'Catalog_id')) {
                $table->unsignedBigInteger('Catalog_id')->nullable()->after('CallNumber')->index();
            }
            if (! Schema::hasColumn('collections', 'QuarantinedAt')) {
                $table->timestamp('QuarantinedAt')->nullable()->after('LoanDurationDays');
            }
        });
    }

    public function down(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            if (Schema::hasColumn('collections', 'QuarantinedAt')) {
                $table->dropColumn('QuarantinedAt');
            }
            if (Schema::hasColumn('collections', 'Catalog_id')) {
                $table->dropColumn('Catalog_id');
            }
        });

        Schema::dropIfExists('catalogfiles');
        Schema::dropIfExists('koleksi_usulan');
        Schema::dropIfExists('catalogs');
    }
};

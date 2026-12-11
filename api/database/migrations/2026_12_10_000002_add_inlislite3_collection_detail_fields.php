<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('catalogs', function (Blueprint $table) {
            $table->string('TitlePrefix', 50)->nullable()->after('Title');
            $table->string('SubTitle', 255)->nullable()->after('TitlePrefix');
            $table->string('ResponsibilityStatement', 255)->nullable()->after('SubTitle');
            $table->string('FormerTitle', 255)->nullable()->after('ResponsibilityStatement');
            $table->string('AuthorType', 60)->nullable()->after('Author');
            $table->string('AdditionalAuthor', 255)->nullable()->after('AuthorType');
            $table->string('AdditionalAuthorType', 60)->nullable()->after('AdditionalAuthor');
            $table->string('CurrentFrequency', 100)->nullable()->after('PublishYear');
            $table->string('FormerFrequency', 100)->nullable()->after('CurrentFrequency');
            $table->string('PhysicalPages', 80)->nullable()->after('FormerFrequency');
            $table->string('IllustrationInfo', 120)->nullable()->after('PhysicalPages');
            $table->string('Dimensions', 80)->nullable()->after('IllustrationInfo');
            $table->string('AccompanyingMaterial', 120)->nullable()->after('Dimensions');
            $table->string('SubjectType', 80)->nullable()->after('Subject');
            $table->string('ISSN', 60)->nullable()->after('ISBN');
            $table->string('NoteType', 60)->nullable()->after('CallNumber');
            $table->text('Notes')->nullable()->after('NoteType');
            $table->string('OnlineLocation', 255)->nullable()->after('Notes');
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->string('RFID', 120)->nullable()->after('NomorBarcode');
            $table->string('SourceDetail', 150)->nullable()->after('SourceName');
            $table->string('Currency', 20)->nullable()->default('IDR')->after('LocationName');
            $table->decimal('Price', 14, 2)->nullable()->after('Currency');
            $table->string('SerialEdition', 120)->nullable()->after('Price');
            $table->date('SerialPublishDate')->nullable()->after('SerialEdition');
            $table->string('SerialAccompanyingMaterial', 150)->nullable()->after('SerialPublishDate');
            $table->string('SerialOtherInfo', 255)->nullable()->after('SerialAccompanyingMaterial');
        });
    }

    public function down(): void
    {
        Schema::table('catalogs', function (Blueprint $table) {
            $table->dropColumn([
                'TitlePrefix',
                'SubTitle',
                'ResponsibilityStatement',
                'FormerTitle',
                'AuthorType',
                'AdditionalAuthor',
                'AdditionalAuthorType',
                'CurrentFrequency',
                'FormerFrequency',
                'PhysicalPages',
                'IllustrationInfo',
                'Dimensions',
                'AccompanyingMaterial',
                'SubjectType',
                'ISSN',
                'NoteType',
                'Notes',
                'OnlineLocation',
            ]);
        });

        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn([
                'RFID',
                'SourceDetail',
                'Currency',
                'Price',
                'SerialEdition',
                'SerialPublishDate',
                'SerialAccompanyingMaterial',
                'SerialOtherInfo',
            ]);
        });
    }
};

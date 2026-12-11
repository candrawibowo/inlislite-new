<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('members')) {
            Schema::create('members', function (Blueprint $table) {
                $table->id('ID');
                $table->string('MemberNo', 50)->unique();
                $table->string('Fullname');
                $table->string('IdentityNo', 100)->unique();
                $table->string('Email')->nullable();
                $table->string('Phone', 100)->nullable();
                $table->string('Address')->nullable();
                $table->unsignedInteger('JenisAnggota_id')->default(1);
                $table->unsignedInteger('StatusAnggota_id')->default(3); // 3 = Aktif, 5 = Suspend, 1 = Pending
                $table->date('RegisterDate');
                $table->date('EndDate');
                $table->unsignedInteger('MaxLoanQuota')->default(3);
                $table->date('SuspendUntil')->nullable();
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('collections')) {
            Schema::create('collections', function (Blueprint $table) {
                $table->id('ID');
                $table->string('NomorBarcode', 100)->unique();
                $table->string('NoInduk', 100)->nullable();
                $table->string('Title');
                $table->string('Author')->nullable();
                $table->string('CallNumber', 100)->nullable();
                $table->unsignedInteger('Status_id')->default(1); // 1 = Tersedia, 5 = Dipinjam, 3 = Rusak
                $table->unsignedInteger('LoanDurationDays')->default(7);
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('collectionloans')) {
            Schema::create('collectionloans', function (Blueprint $table) {
                $table->string('ID', 64)->primary();
                $table->unsignedInteger('CollectionCount')->default(0);
                $table->unsignedInteger('LateCount')->default(0);
                $table->unsignedInteger('ExtendCount')->default(0);
                $table->unsignedInteger('LoanCount')->default(0);
                $table->unsignedInteger('ReturnCount')->default(0);
                $table->unsignedBigInteger('Member_id')->index();
                $table->unsignedInteger('Branch_id')->default(1);
                $table->unsignedBigInteger('CreateBy')->nullable();
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('collectionloanitems')) {
            Schema::create('collectionloanitems', function (Blueprint $table) {
                $table->id('ID');
                $table->string('CollectionLoan_id', 64)->index();
                $table->timestamp('LoanDate');
                $table->timestamp('DueDate');
                $table->timestamp('ActualReturn')->nullable();
                $table->unsignedInteger('LateDays')->default(0);
                $table->string('LoanStatus', 50)->default('Loan'); // Loan, Return
                $table->unsignedBigInteger('Collection_id')->index();
                $table->unsignedBigInteger('member_id')->index();
                $table->unsignedBigInteger('CreateBy')->nullable();
                $table->timestamp('CreateDate')->nullable();
                $table->timestamp('UpdateDate')->nullable();
            });
        }

        if (! Schema::hasTable('pelanggaran')) {
            Schema::create('pelanggaran', function (Blueprint $table) {
                $table->id('ID');
                $table->string('CollectionLoan_id', 64)->index();
                $table->unsignedBigInteger('CollectionLoanItem_id')->index();
                $table->unsignedInteger('JenisPelanggaran_id')->default(1); // 1 = Terlambat, 2 = Rusak, 3 = Hilang
                $table->decimal('JumlahDenda', 12, 2)->default(0);
                $table->unsignedInteger('JumlahSuspend')->default(0);
                $table->boolean('Paid')->default(false);
                $table->string('Notes')->nullable();
                $table->unsignedBigInteger('Member_id')->index();
                $table->unsignedBigInteger('Collection_id')->index();
                $table->unsignedBigInteger('CreateBy')->nullable();
                $table->timestamp('CreateDate')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pelanggaran');
        Schema::dropIfExists('collectionloanitems');
        Schema::dropIfExists('collectionloans');
        Schema::dropIfExists('collections');
        Schema::dropIfExists('members');
    }
};

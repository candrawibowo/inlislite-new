<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            if (! Schema::hasColumn('members', 'IdentityType')) {
                $table->string('IdentityType', 50)->nullable();
                $table->string('PlaceOfBirth', 120)->nullable();
                $table->date('DateOfBirth')->nullable();
                $table->string('Province', 120)->nullable();
                $table->string('City', 120)->nullable();
                $table->string('AddressNow')->nullable();
                $table->string('ProvinceNow', 120)->nullable();
                $table->string('CityNow', 120)->nullable();
                $table->string('HomePhone', 100)->nullable();
                $table->string('Gender', 32)->nullable();
                $table->string('EducationLevel', 100)->nullable();
                $table->string('JobName', 100)->nullable();
                $table->string('MotherName', 150)->nullable();
                $table->string('InstitutionName')->nullable();
                $table->string('InstitutionAddress')->nullable();
                $table->string('InstitutionPhone', 100)->nullable();
                $table->string('EmergencyName', 150)->nullable();
                $table->string('EmergencyAddress')->nullable();
                $table->string('EmergencyPhone', 100)->nullable();
                $table->string('EmergencyRelation', 100)->nullable();
                $table->string('MaritalStatus', 50)->nullable();
                $table->string('Religion', 50)->nullable();
                $table->string('UnitKerja', 150)->nullable();
                $table->text('Notes')->nullable();
                $table->decimal('RegistrationFee', 12, 2)->default(0);
                $table->boolean('IsPaid')->default(false);
                $table->json('LoanLocations')->nullable();
                $table->json('LoanCollectionTypes')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $cols = [
                'IdentityType', 'PlaceOfBirth', 'DateOfBirth', 'Province', 'City',
                'AddressNow', 'ProvinceNow', 'CityNow', 'HomePhone', 'Gender',
                'EducationLevel', 'JobName', 'MotherName', 'InstitutionName',
                'InstitutionAddress', 'InstitutionPhone', 'EmergencyName',
                'EmergencyAddress', 'EmergencyPhone', 'EmergencyRelation',
                'MaritalStatus', 'Religion', 'UnitKerja', 'Notes',
                'RegistrationFee', 'IsPaid', 'LoanLocations', 'LoanCollectionTypes',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

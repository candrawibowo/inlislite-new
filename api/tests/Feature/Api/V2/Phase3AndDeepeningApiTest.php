<?php

namespace Tests\Feature\Api\V2;

use App\Models\CollectionBooking;
use App\Models\Locker;
use App\Models\StockOpname;
use App\Models\Survey;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class Phase3AndDeepeningApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Sanctum::actingAs(User::first());
    }

    public function test_read_on_location_and_locker_and_deposit_and_survey(): void
    {
        // Read on location in -> out
        $this->postJson('/api/v2/read-on-location/scan', ['barcode' => 'B0001', 'mode' => 'in'])->assertCreated();
        $this->postJson('/api/v2/read-on-location/scan', ['barcode' => 'B0001', 'mode' => 'out'])->assertOk();

        // Locker checkin -> checkout
        $locker = Locker::first();
        $this->postJson('/api/v2/lockers/transactions', [
            'locker_id' => $locker->ID,
            'action' => 'checkin',
            'member_no' => 'MBR20260001',
        ])->assertCreated();
        $this->assertEquals('OCCUPIED', $locker->fresh()->Status);

        $this->postJson('/api/v2/lockers/transactions', [
            'locker_id' => $locker->ID,
            'action' => 'checkout',
        ])->assertOk();
        $this->assertEquals('AVAILABLE', $locker->fresh()->Status);

        // Deposit UU 4/1990
        $this->postJson('/api/v2/deposits', [
            'publisher_name' => 'Gramedia',
            'title' => 'Ensiklopedia Nusantara',
            'deposit_type' => 'KARYA_CETAK',
            'copies' => 2,
        ])->assertCreated()
            ->assertJsonStructure(['data' => ['letter_no', 'thank_you_letter_no']]);

        // Survey response
        $survey = Survey::first();
        $this->postJson("/api/v2/surveys/{$survey->ID}/responses", [
            'respondent_name' => 'Penguji',
            'rating' => 5,
            'comment' => 'Sangat baik',
        ])->assertCreated();

        // Reports & Settings
        $this->getJson('/api/v2/reports?domain=circulation')->assertOk()->assertJsonPath('success', true);
        $this->putJson('/api/v2/settings/sirkulasi', [
            'settings' => [['key' => 'fine_per_day', 'value' => '1500']],
        ])->assertOk();
    }

    public function test_circulation_renewal_booking_fulfill_and_stock_opname(): void
    {
        // Renewal on existing active loan B0004
        $this->postJson('/api/v2/circulation/renewals', [
            'barcode' => 'B0004',
            'extend_days' => 5,
        ])->assertOk();

        // Fulfill seeded pending booking (MBR20260001 -> B0005)
        $booking = CollectionBooking::where('Status', 'PENDING')->first();
        $this->postJson("/api/v2/circulation/bookings/{$booking->ID}/fulfill")
            ->assertOk()
            ->assertJsonStructure(['data' => ['loan_id']]);

        // Stock opname scan + close
        $session = StockOpname::where('Status', 'OPEN')->first();
        $this->postJson("/api/v2/circulation/stock-opname/sessions/{$session->ID}/scan", [
            'barcode' => 'B0001',
            'condition' => 'BAIK',
        ])->assertOk()
            ->assertJsonPath('data.scanned_total', 1);

        $this->postJson("/api/v2/circulation/stock-opname/sessions/{$session->ID}/close")
            ->assertOk()
            ->assertJsonPath('data.status', 'CLOSED');
    }
}

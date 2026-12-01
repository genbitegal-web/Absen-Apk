<?php

namespace Tests\Feature;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    private Komisariat $ups;

    private Komisariat $uin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ups = Komisariat::create([
            'code' => 'UPS',
            'name' => 'GenBI Komisariat UPS',
            'university' => 'Universitas Pancasakti Tegal',
        ]);

        $this->uin = Komisariat::create([
            'code' => 'UIN',
            'name' => 'GenBI Komisariat UIN',
            'university' => 'UIN K.H. Abdurrahman Wahid Pekalongan',
        ]);
    }

    public function test_admin_korwil_dashboard_displays_komisariat_and_member_activity_statistics(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $memberUps = User::factory()->memberOf($this->ups, Division::Sdm)->create(['name' => 'Bima Sakti']);
        $memberUin = User::factory()->memberOf($this->uin, Division::Komunikasi)->create(['name' => 'Citra Kirana']);

        // 1 Korwil event (open) + 1 UPS event (closed)
        $korwilEvent = Event::create([
            'title' => 'Rakor Korwil',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now(),
            'token_code' => 'KWL01',
            'status' => EventStatus::Open,
        ]);

        $upsEvent = Event::create([
            'title' => 'Internal UPS',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->ups->id,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->subDay(),
            'token_code' => 'UPS01',
            'status' => EventStatus::Closed,
        ]);

        // Draft event should NOT reduce keaktifan percentage
        Event::create([
            'title' => 'Draft Kegiatan',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDays(5),
            'token_code' => 'DRF01',
            'status' => EventStatus::Draft,
        ]);

        // Bima Sakti (UPS): hadir 1 dari 2 kegiatan (50%)
        Attendance::create([
            'event_id' => $korwilEvent->id,
            'user_id' => $memberUps->id,
            'status' => AttendanceStatus::Hadir,
            'method' => AttendanceMethod::Qr,
            'checked_in_at' => now(),
            'recorded_by' => $korwilAdmin->id,
        ]);

        // Citra Kirana (UIN): hadir 1 dari 1 kegiatan (100%)
        Attendance::create([
            'event_id' => $korwilEvent->id,
            'user_id' => $memberUin->id,
            'status' => AttendanceStatus::Hadir,
            'method' => AttendanceMethod::Qr,
            'checked_in_at' => now(),
            'recorded_by' => $korwilAdmin->id,
        ]);

        $response = $this->actingAs($korwilAdmin)->get(route('dashboard'));
        $response->assertOk();
        $response->assertSee('Statistik Keaktifan Komisariat');
        $response->assertSee('Statistik Keaktifan Anggota');
        $response->assertSee('Bima Sakti');
        $response->assertSee('50%');
        $response->assertSee('Citra Kirana');
        $response->assertSee('100%');

        // Filter by komisariat_id
        $filtered = $this->actingAs($korwilAdmin)->get(route('dashboard', ['komisariat_id' => $this->ups->id]));
        $filtered->assertOk();
        $filtered->assertSee('Bima Sakti');
        $filtered->assertDontSee('Citra Kirana');
    }

    public function test_admin_komisariat_dashboard_only_shows_own_komisariat_members_activity(): void
    {
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $memberUps = User::factory()->memberOf($this->ups, Division::External)->create(['name' => 'Dian Pratama']);
        $memberUin = User::factory()->memberOf($this->uin, Division::External)->create(['name' => 'Eko Saputra']);

        $response = $this->actingAs($adminUps)->get(route('dashboard'));
        $response->assertOk();
        $response->assertDontSee('Statistik Keaktifan Komisariat');
        $response->assertSee('Statistik Keaktifan Anggota');
        $response->assertSee($memberUps->name);
        $response->assertDontSee($memberUin->name);
    }
}

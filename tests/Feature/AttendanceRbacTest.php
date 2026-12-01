<?php

namespace Tests\Feature;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceRbacTest extends TestCase
{
    use RefreshDatabase;

    private Komisariat $ups;

    private Komisariat $phb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ups = Komisariat::create([
            'code' => 'UPS',
            'name' => 'GenBI Komisariat UPS',
            'university' => 'Universitas Pancasakti Tegal',
        ]);

        $this->phb = Komisariat::create([
            'code' => 'PHB',
            'name' => 'GenBI Komisariat Poltek',
            'university' => 'Politeknik Harapan Bersama',
        ]);
    }

    public function test_member_dashboard_and_events_show_only_relevant_events(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();

        $korwilAll = Event::create([
            'title' => 'Rapat Akbar Korwil',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'KWLALL',
            'status' => EventStatus::Open,
        ]);

        $korwilPhbOnly = Event::create([
            'title' => 'Khusus Korwil ke PHB',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => false,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'KWLPHB',
            'status' => EventStatus::Open,
        ]);
        $korwilPhbOnly->targetKomisariats()->sync([$this->phb->id]);

        $upsEvent = Event::create([
            'title' => 'Internal UPS',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->ups->id,
            'is_all_komisariats' => false,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'UPSINT',
            'status' => EventStatus::Open,
        ]);

        $phbEvent = Event::create([
            'title' => 'Internal Poltek',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->phb->id,
            'is_all_komisariats' => false,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'PHBINT',
            'status' => EventStatus::Open,
        ]);

        // Dashboard utama anggota
        $dashboardResponse = $this->actingAs($memberUps)->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee($memberUps->name);
        $dashboardResponse->assertSee($korwilAll->title);
        $dashboardResponse->assertSee($upsEvent->title);
        $dashboardResponse->assertSee('Tampilkan QR Absen Saya');
        $dashboardResponse->assertDontSee($phbEvent->title);

        // Halaman daftar kegiatan
        $eventsResponse = $this->actingAs($memberUps)->get(route('events.index'));
        $eventsResponse->assertOk();
        $eventsResponse->assertSee($korwilAll->title);
        $eventsResponse->assertSee($upsEvent->title);
        $eventsResponse->assertDontSee($korwilPhbOnly->title);
        $eventsResponse->assertDontSee($phbEvent->title);
    }

    public function test_admin_komisariat_creating_event_issues_qr_only_for_own_komisariat(): void
    {
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();
        $memberPhb = User::factory()->memberOf($this->phb)->create();

        // Attempt payload tampering to create a korwil event for another komisariat
        $response = $this->actingAs($adminUps)->post(route('events.store'), [
            'title' => 'Kegiatan Paksa Korwil',
            'level' => 'korwil',
            'komisariat_id' => $this->phb->id,
            'is_all_komisariats' => true,
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'open',
            'token_code' => 'TEST99',
        ]);

        $response->assertRedirect(route('events.manage'));

        $event = Event::where('title', 'Kegiatan Paksa Korwil')->firstOrFail();
        $this->assertEquals(EventLevel::Komisariat, $event->level);
        $this->assertEquals($this->ups->id, $event->komisariat_id);

        // Tiket QR otomatis terbit untuk member UPS, tapi tidak untuk member PHB
        $this->assertDatabaseHas('event_tickets', [
            'event_id' => $event->id,
            'user_id' => $memberUps->id,
        ]);
        $this->assertDatabaseMissing('event_tickets', [
            'event_id' => $event->id,
            'user_id' => $memberPhb->id,
        ]);
    }

    public function test_member_can_view_personal_qr_ticket_and_admin_can_scan_it(): void
    {
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();
        $memberPhb = User::factory()->memberOf($this->phb)->create();

        $event = Event::create([
            'title' => 'Workshop GenBI UPS',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->ups->id,
            'is_all_komisariats' => false,
            'created_by' => $adminUps->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'WKUPS1',
            'status' => EventStatus::Open,
        ]);
        $event->issueTicketsForEligibleMembers();

        // Member PHB ditolak membuka tiket event UPS
        $this->actingAs($memberPhb)->get(route('events.ticket', $event))->assertForbidden();

        // Member UPS melihat tiket QR pribadi (SVG rendered)
        $ticketResponse = $this->actingAs($memberUps)->get(route('events.ticket', $event));
        $ticketResponse->assertOk();
        $ticket = EventTicket::where('event_id', $event->id)->where('user_id', $memberUps->id)->firstOrFail();
        $ticketResponse->assertSee($ticket->qr_token);
        $ticketResponse->assertSee('<svg', false);

        // Admin UPS membuka halaman scanner & memindai QR anggota
        $this->actingAs($adminUps)->get(route('events.scan', $event))->assertOk();

        $scanResponse = $this->actingAs($adminUps)->postJson(route('events.scan.store', $event), [
            'qr_token' => $ticket->qr_token,
        ]);
        $scanResponse->assertOk()
            ->assertJson([
                'ok' => true,
                'already_checked_in' => false,
            ]);

        $this->assertDatabaseHas('attendances', [
            'event_id' => $event->id,
            'user_id' => $memberUps->id,
            'status' => AttendanceStatus::Hadir->value,
            'method' => AttendanceMethod::Qr->value,
            'recorded_by' => $adminUps->id,
        ]);
        $this->assertNotNull($ticket->fresh()->used_at);

        // Scan ulang tidak menggandakan presensi
        $rescan = $this->actingAs($adminUps)->postJson(route('events.scan.store', $event), [
            'qr_token' => $ticket->qr_token,
        ]);
        $rescan->assertOk()->assertJson([
            'ok' => true,
            'already_checked_in' => true,
        ]);
        $this->assertEquals(1, Attendance::count());
    }

    public function test_admin_komisariat_cannot_scan_or_manage_other_komisariat_event(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $memberPhb = User::factory()->memberOf($this->phb)->create();

        $phbEvent = Event::create([
            'title' => 'Kegiatan Poltek',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->phb->id,
            'is_all_komisariats' => false,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'PHB999',
            'status' => EventStatus::Open,
        ]);
        $ticketPhb = $phbEvent->issueTicketFor($memberPhb);

        $this->actingAs($adminUps)->get(route('events.recap', $phbEvent))->assertForbidden();
        $this->actingAs($adminUps)->get(route('events.scan', $phbEvent))->assertForbidden();
        $this->actingAs($adminUps)->postJson(route('events.scan.store', $phbEvent), [
            'qr_token' => $ticketPhb->qr_token,
        ])->assertForbidden();
        $this->actingAs($adminUps)->patch(route('events.toggle-status', $phbEvent))->assertForbidden();
    }

    public function test_admin_korwil_can_create_selected_komisariat_event_and_scan_participants(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();
        $memberPhb = User::factory()->memberOf($this->phb)->create();

        $this->actingAs($korwilAdmin)->post(route('events.store'), [
            'title' => 'Pelatihan Khusus UPS',
            'level' => 'korwil',
            'is_all_komisariats' => false,
            'target_komisariat_ids' => [$this->ups->id],
            'starts_at' => now()->addDay()->format('Y-m-d H:i:s'),
            'status' => 'open',
            'token_code' => 'KWLSEL',
        ])->assertRedirect(route('events.manage'));

        $event = Event::where('token_code', 'KWLSEL')->firstOrFail();
        $this->assertTrue($event->targetKomisariats->contains($this->ups));
        $this->assertFalse($event->targetKomisariats->contains($this->phb));

        $this->assertDatabaseHas('event_tickets', ['event_id' => $event->id, 'user_id' => $memberUps->id]);
        $this->assertDatabaseMissing('event_tickets', ['event_id' => $event->id, 'user_id' => $memberPhb->id]);

        $this->actingAs($korwilAdmin)->get(route('events.recap', $event))->assertOk();
        $this->actingAs($korwilAdmin)->get(route('events.scan', $event))->assertOk();
    }

    public function test_member_cannot_access_admin_routes(): void
    {
        $member = User::factory()->memberOf($this->ups)->create();

        $this->actingAs($member)->get(route('events.manage'))->assertForbidden();
        $this->actingAs($member)->post(route('events.store'), [])->assertForbidden();
    }

    public function test_history_profile_manage_and_export_pages_render_properly(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();

        $event = Event::create([
            'title' => 'Sosialisasi BI',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'BI2026',
            'status' => EventStatus::Open,
        ]);

        Attendance::create([
            'event_id' => $event->id,
            'user_id' => $memberUps->id,
            'status' => AttendanceStatus::Hadir,
            'method' => AttendanceMethod::Qr,
            'checked_in_at' => now(),
            'recorded_by' => $korwilAdmin->id,
        ]);

        $this->actingAs($memberUps)->get(route('attendance.history'))->assertOk()->assertSee('Sosialisasi BI');
        $this->actingAs($memberUps)->get(route('profile.edit'))->assertOk()->assertSee($memberUps->email);
        $this->actingAs($korwilAdmin)->get(route('events.manage'))->assertOk()->assertSee('Sosialisasi BI');
        $this->actingAs($korwilAdmin)->get(route('events.export', $event))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DivisionAdminRbacTest extends TestCase
{
    use RefreshDatabase;

    private Komisariat $ups;

    private Komisariat $uibn;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ups = Komisariat::create([
            'code' => 'UPS',
            'name' => 'GenBI Komisariat UPS',
            'university' => 'Universitas Pancasakti Tegal',
        ]);

        $this->uibn = Komisariat::create([
            'code' => 'UIBN',
            'name' => 'GenBI Komisariat UIBN',
            'university' => 'Universitas Islam Bakti Negara Tegal',
        ]);
    }

    public function test_admin_divisi_can_create_division_only_event_and_only_division_members_get_qr(): void
    {
        $adminSdmUps = User::factory()->adminDivisi($this->ups, Division::Sdm)->create();
        $memberSdmUps = User::factory()->memberOf($this->ups, Division::Sdm)->create();
        $memberKomUps = User::factory()->memberOf($this->ups, Division::Komunikasi)->create();
        $memberSdmUibn = User::factory()->memberOf($this->uibn, Division::Sdm)->create();

        // Attempt payload tampering to create korwil or another division/komsat event
        $response = $this->actingAs($adminSdmUps)->post(route('events.store'), [
            'title' => 'Rapat Internal SDM UPS',
            'level' => 'korwil',
            'komisariat_id' => $this->uibn->id,
            'division' => Division::External->value,
            'is_division_only' => '1',
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'status' => 'open',
            'token_code' => 'SDMUPS1',
        ]);

        $response->assertRedirect(route('events.manage'));

        $event = Event::where('token_code', 'SDMUPS1')->firstOrFail();
        $this->assertEquals(EventLevel::Divisi, $event->level);
        $this->assertEquals($this->ups->id, $event->komisariat_id);
        $this->assertEquals(Division::Sdm, $event->division);
        $this->assertTrue($event->is_division_only);

        // Hanya anggota divisi SDM di UPS yang mendapat tiket QR dan bisa melihat acara
        $this->assertDatabaseHas('event_tickets', ['event_id' => $event->id, 'user_id' => $memberSdmUps->id]);
        $this->assertDatabaseMissing('event_tickets', ['event_id' => $event->id, 'user_id' => $memberKomUps->id]);
        $this->assertDatabaseMissing('event_tickets', ['event_id' => $event->id, 'user_id' => $memberSdmUibn->id]);

        $this->actingAs($memberSdmUps)->get(route('events.ticket', $event))->assertOk();
        $this->actingAs($memberKomUps)->get(route('events.ticket', $event))->assertForbidden();
        $this->actingAs($memberSdmUibn)->get(route('events.ticket', $event))->assertForbidden();
    }

    public function test_admin_divisi_can_create_komisariat_wide_event_for_all_divisions_in_own_komsat(): void
    {
        $adminKomUps = User::factory()->adminDivisi($this->ups, Division::Komunikasi)->create();
        $memberKomUps = User::factory()->memberOf($this->ups, Division::Komunikasi)->create();
        $memberExtUps = User::factory()->memberOf($this->ups, Division::External)->create();
        $memberKomUibn = User::factory()->memberOf($this->uibn, Division::Komunikasi)->create();

        $this->actingAs($adminKomUps)->post(route('events.store'), [
            'title' => 'Seminar Komunikasi Satu Komsat UPS',
            'is_division_only' => '0',
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'status' => 'open',
            'token_code' => 'KOMUPS1',
        ])->assertRedirect(route('events.manage'));

        $event = Event::where('token_code', 'KOMUPS1')->firstOrFail();
        $this->assertEquals(EventLevel::Divisi, $event->level);
        $this->assertEquals($this->ups->id, $event->komisariat_id);
        $this->assertEquals(Division::Komunikasi, $event->division);
        $this->assertFalse($event->is_division_only);

        // Seluruh anggota di komsat UPS (Komunikasi & External) mendapat tiket, UIBN tidak
        $this->assertDatabaseHas('event_tickets', ['event_id' => $event->id, 'user_id' => $memberKomUps->id]);
        $this->assertDatabaseHas('event_tickets', ['event_id' => $event->id, 'user_id' => $memberExtUps->id]);
        $this->assertDatabaseMissing('event_tickets', ['event_id' => $event->id, 'user_id' => $memberKomUibn->id]);

        // Admin Divisi Komunikasi dapat scan QR anggota divisi External karena cakupannya satu komsat
        $ticketExt = $event->issueTicketFor($memberExtUps);
        $this->actingAs($adminKomUps)
            ->postJson(route('events.scan.store', $event), ['qr_token' => $ticketExt->qr_token])
            ->assertOk()
            ->assertJson(['ok' => true, 'already_checked_in' => false]);

        $this->assertDatabaseHas('attendances', [
            'event_id' => $event->id,
            'user_id' => $memberExtUps->id,
            'status' => AttendanceStatus::Hadir->value,
            'method' => AttendanceMethod::Qr->value,
        ]);
    }

    public function test_admin_divisi_cannot_manage_other_division_komisariat_or_korwil_events(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $komsatAdminUps = User::factory()->adminKomisariat($this->ups)->create();
        $adminSdmUps = User::factory()->adminDivisi($this->ups, Division::Sdm)->create();
        $adminExtUps = User::factory()->adminDivisi($this->ups, Division::External)->create();

        $extEvent = Event::create([
            'title' => 'Kegiatan External UPS',
            'level' => EventLevel::Divisi,
            'komisariat_id' => $this->ups->id,
            'division' => Division::External,
            'is_division_only' => true,
            'created_by' => $adminExtUps->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'EXT01',
            'status' => EventStatus::Open,
        ]);

        $komsatEvent = Event::create([
            'title' => 'Musyawarah Komsat UPS',
            'level' => EventLevel::Komisariat,
            'komisariat_id' => $this->ups->id,
            'created_by' => $komsatAdminUps->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'KMS01',
            'status' => EventStatus::Open,
        ]);

        $korwilEvent = Event::create([
            'title' => 'Rakor Korwil',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'KWL01',
            'status' => EventStatus::Open,
        ]);

        // Admin Divisi SDM dilarang kelola event External, Komsat, dan Korwil
        $this->actingAs($adminSdmUps)->get(route('events.recap', $extEvent))->assertForbidden();
        $this->actingAs($adminSdmUps)->get(route('events.scan', $extEvent))->assertForbidden();
        $this->actingAs($adminSdmUps)->get(route('events.recap', $komsatEvent))->assertForbidden();
        $this->actingAs($adminSdmUps)->get(route('events.recap', $korwilEvent))->assertForbidden();

        // Admin Komisariat UPS tetap bisa memantau & kelola event divisi di komsatnya sendiri
        $this->actingAs($komsatAdminUps)->get(route('events.recap', $extEvent))->assertOk();
    }

    public function test_admin_komisariat_can_assign_admin_divisi_and_admin_divisi_only_adds_own_division_members(): void
    {
        $komsatAdminUps = User::factory()->adminKomisariat($this->ups)->create();
        $adminSdmUps = User::factory()->adminDivisi($this->ups, Division::Sdm)->create();

        // Admin Komisariat mengangkat user baru sebagai Admin Divisi External
        $this->actingAs($komsatAdminUps)->post(route('users.store'), [
            'name' => 'Ketua Divisi External',
            'email' => 'ext.ups@genbitegal.test',
            'role' => UserRole::AdminDivisi->value,
            'division' => Division::External->value,
            'password' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'ext.ups@genbitegal.test',
            'role' => UserRole::AdminDivisi->value,
            'komisariat_id' => $this->ups->id,
            'division' => Division::External->value,
        ]);

        // Admin Divisi SDM hanya bisa menambah anggota biasa di komsat UPS & divisi SDM
        $this->actingAs($adminSdmUps)->post(route('users.store'), [
            'name' => 'Anggota SDM Baru',
            'email' => 'sdm.member@genbitegal.test',
            'role' => UserRole::AdminKorwil->value, // mencoba eskalasi role
            'komisariat_id' => $this->uibn->id,
            'division' => Division::External->value,
            'password' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'sdm.member@genbitegal.test',
            'role' => UserRole::Member->value,
            'komisariat_id' => $this->ups->id,
            'division' => Division::Sdm->value,
        ]);
    }
}

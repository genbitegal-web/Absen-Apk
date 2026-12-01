<?php

namespace Tests\Feature;

use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\KorwilMinistry;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KorwilMinistryTest extends TestCase
{
    use RefreshDatabase;

    private Komisariat $ups;

    private Komisariat $uin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ups = Komisariat::create([
            'code' => 'UPS',
            'name' => 'GenBI Komisariat UPS Tegal',
            'university' => 'Universitas Pancasakti Tegal',
            'is_active' => true,
        ]);

        $this->uin = Komisariat::create([
            'code' => 'UIN',
            'name' => 'GenBI Komisariat UIN Pekalongan',
            'university' => 'UIN K.H. Abdurrahman Wahid Pekalongan',
            'is_active' => true,
        ]);
    }

    public function test_admin_korwil_can_assign_ministry_admins_and_members_keeping_home_komisariat(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();

        $this->actingAs($korwilAdmin)
            ->post(route('users.store'), [
                'name' => 'Ketua Kemenkeu Korwil',
                'email' => 'kemenkeu@genbitegal.org',
                'role' => UserRole::AdminKementerian->value,
                'komisariat_id' => $this->ups->id,
                'ministry' => KorwilMinistry::Keuangan->value,
                'password' => 'password123',
            ])
            ->assertRedirect(route('users.index'));

        $kemenkeuAdmin = User::where('email', 'kemenkeu@genbitegal.org')->firstOrFail();
        $this->assertSame(UserRole::AdminKementerian, $kemenkeuAdmin->role);
        $this->assertSame(KorwilMinistry::Keuangan, $kemenkeuAdmin->ministry);
        $this->assertSame($this->ups->id, $kemenkeuAdmin->komisariat_id);

        // Anggota komisariat dapat didaftarkan sekaligus ke Kementerian SDM Korwil
        $this->actingAs($korwilAdmin)
            ->post(route('users.store'), [
                'name' => 'Staf KemenSDM',
                'email' => 'stafsdm@genbitegal.org',
                'role' => UserRole::Member->value,
                'komisariat_id' => $this->uin->id,
                'division' => Division::Sdm->value,
                'ministry' => KorwilMinistry::Sdm->value,
                'password' => 'password123',
            ])
            ->assertRedirect(route('users.index'));

        $stafSdm = User::where('email', 'stafsdm@genbitegal.org')->firstOrFail();
        $this->assertSame($this->uin->id, $stafSdm->komisariat_id);
        $this->assertSame(Division::Sdm, $stafSdm->division);
        $this->assertSame(KorwilMinistry::Sdm, $stafSdm->ministry);
    }

    public function test_admin_kementerian_can_create_and_scope_ministry_events(): void
    {
        $adminKomunikasi = User::factory()
            ->adminKementerian(KorwilMinistry::Komunikasi, $this->ups)
            ->create();
        $adminKeuangan = User::factory()
            ->adminKementerian(KorwilMinistry::Keuangan, $this->uin)
            ->create();

        $memberKomunikasi = User::factory()->memberOf($this->ups, Division::Komunikasi, KorwilMinistry::Komunikasi)->create([
            'name' => 'Anggota Kemenkom',
        ]);
        $memberKeuangan = User::factory()->memberOf($this->uin, Division::External, KorwilMinistry::Keuangan)->create([
            'name' => 'Anggota Kemenkeu',
        ]);

        // Admin Kementerian Komunikasi membuat sesi khusus Kementerian Komunikasi
        // (mencoba mengisi level/ministry lain harus dipaksa ke kementeriannya sendiri)
        $this->actingAs($adminKomunikasi)
            ->post(route('events.store'), [
                'title' => 'Rapat Kementerian Komunikasi',
                'level' => EventLevel::Korwil->value,
                'ministry' => KorwilMinistry::Keuangan->value,
                'is_ministry_only' => '1',
                'mode' => 'online',
                'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
                'status' => 'open',
                'token_code' => 'KOM001',
            ])
            ->assertRedirect(route('events.manage'));

        $eventKom = Event::where('token_code', 'KOM001')->firstOrFail();
        $this->assertSame(EventLevel::Kementerian, $eventKom->level);
        $this->assertSame(KorwilMinistry::Komunikasi, $eventKom->ministry);
        $this->assertTrue($eventKom->is_ministry_only);

        // Hanya anggota Kementerian Komunikasi yang bisa melihat & mengisi absen sesi khusus kementerian
        $this->actingAs($memberKomunikasi)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Rapat Kementerian Komunikasi')
            ->assertSee('Kementerian Komunikasi');

        $this->actingAs($memberKeuangan)
            ->get(route('events.index'))
            ->assertOk()
            ->assertDontSee('Rapat Kementerian Komunikasi');

        $this->actingAs($memberKeuangan)
            ->post(route('events.attend', $eventKom), [
                'token_code' => 'KOM001',
                'notes' => 'Mencoba mengisi sesi kementerian lain secara langsung.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseCount('attendances', 0);

        // Admin Kementerian Keuangan tidak dapat membuka rekap atau mengubah status sesi Kementerian Komunikasi
        $this->actingAs($adminKeuangan)
            ->get(route('events.recap', $eventKom))
            ->assertForbidden();

        // Sesi terbuka lintas kementerian (is_ministry_only = 0) dapat dilihat semua anggota Korwil
        $this->actingAs($adminKeuangan)
            ->post(route('events.store'), [
                'title' => 'Sosialisasi Transparansi Keuangan Korwil',
                'level' => EventLevel::Kementerian->value,
                'ministry' => KorwilMinistry::Keuangan->value,
                'is_ministry_only' => '0',
                'mode' => 'online',
                'starts_at' => now()->addHours(2)->format('Y-m-d H:i:s'),
                'status' => 'open',
                'token_code' => 'KEU001',
            ])
            ->assertRedirect(route('events.manage'));

        $this->actingAs($memberKomunikasi)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Sosialisasi Transparansi Keuangan Korwil');

        // Dashboard Admin Kementerian hanya menghitung anggota kementeriannya
        $this->actingAs($adminKomunikasi)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Anggota Kemenkom')
            ->assertDontSee('Anggota Kemenkeu');
    }
}

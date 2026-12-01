<?php

namespace Tests\Feature;

use App\Enums\EventLevel;
use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementRbacTest extends TestCase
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

    public function test_admins_do_not_have_personal_attendance_menus_or_endpoints(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();

        $event = Event::create([
            'title' => 'Rakor Korwil',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'RAKOR1',
            'status' => EventStatus::Open,
        ]);

        foreach ([$korwilAdmin, $adminUps] as $admin) {
            $dash = $this->actingAs($admin)->get(route('dashboard'));
            $dash->assertOk();
            $dash->assertDontSee('Tampilkan QR Absen Saya');
            $dash->assertDontSee('Riwayat Terbaru');
            $dash->assertSee('Anggota');

            $events = $this->actingAs($admin)->get(route('events.index'));
            $events->assertOk();
            $events->assertDontSee('Tampilkan QR Absen Saya');

            $this->actingAs($admin)->get(route('attendance.history'))->assertForbidden();
            $this->actingAs($admin)->get(route('events.ticket', $event))->assertForbidden();
            $this->actingAs($admin)->post(route('events.attend', $event), ['token_code' => 'RAKOR1'])->assertForbidden();
        }
    }

    public function test_admin_korwil_can_add_member_and_admins_and_update_roles(): void
    {
        $korwilAdmin = User::factory()->adminKorwil()->create();

        $openEvent = Event::create([
            'title' => 'Sosialisasi QRIS',
            'level' => EventLevel::Korwil,
            'is_all_komisariats' => true,
            'created_by' => $korwilAdmin->id,
            'starts_at' => now()->addDay(),
            'token_code' => 'QRIS01',
            'status' => EventStatus::Open,
        ]);

        // Tambah anggota biasa
        $this->actingAs($korwilAdmin)->post(route('users.store'), [
            'name' => 'Dewi Lestari',
            'email' => 'dewi@genbitegal.test',
            'role' => UserRole::Member->value,
            'komisariat_id' => $this->ups->id,
            'member_code' => 'UPS-301',
            'password' => 'password123',
        ])->assertRedirect(route('users.index'));

        $dewi = User::where('email', 'dewi@genbitegal.test')->firstOrFail();
        $this->assertEquals(UserRole::Member, $dewi->role);

        // Tiket QR langsung diterbitkan untuk kegiatan aktif
        $this->assertDatabaseHas('event_tickets', [
            'event_id' => $openEvent->id,
            'user_id' => $dewi->id,
        ]);

        // Tambah admin korwil baru
        $this->actingAs($korwilAdmin)->post(route('users.store'), [
            'name' => 'Sekretaris Korwil',
            'email' => 'sekretaris@genbitegal.test',
            'role' => UserRole::AdminKorwil->value,
            'password' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'sekretaris@genbitegal.test',
            'role' => UserRole::AdminKorwil->value,
            'komisariat_id' => null,
        ]);

        // Ubah role anggota menjadi Admin Komisariat
        $this->actingAs($korwilAdmin)->patch(route('users.update-role', $dewi), [
            'role' => UserRole::AdminKomisariat->value,
        ])->assertSessionHas('success');

        $this->assertEquals(UserRole::AdminKomisariat, $dewi->fresh()->role);
    }

    public function test_admin_komisariat_user_management_is_scoped_to_own_komisariat(): void
    {
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();
        $memberPhb = User::factory()->memberOf($this->phb)->create();
        $korwilAdmin = User::factory()->adminKorwil()->create();

        // Daftar anggota hanya menampilkan milik UPS
        $indexResponse = $this->actingAs($adminUps)->get(route('users.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee($memberUps->name);
        $indexResponse->assertDontSee($memberPhb->name);
        $indexResponse->assertDontSee($korwilAdmin->name);

        // Tidak boleh membuat Admin Korwil
        $this->actingAs($adminUps)->post(route('users.store'), [
            'name' => 'Paksa Korwil',
            'email' => 'paksa@genbitegal.test',
            'role' => UserRole::AdminKorwil->value,
            'komisariat_id' => $this->phb->id,
            'password' => 'password123',
        ])->assertSessionHasErrors('role');

        // Jika mencoba kirim komisariat_id lain saat tambah member, dipaksa masuk ke komisariatnya sendiri
        $this->actingAs($adminUps)->post(route('users.store'), [
            'name' => 'Anggota Baru UPS',
            'email' => 'baru.ups@genbitegal.test',
            'role' => UserRole::Member->value,
            'komisariat_id' => $this->phb->id,
            'password' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'baru.ups@genbitegal.test',
            'komisariat_id' => $this->ups->id,
            'role' => UserRole::Member->value,
        ]);

        // Boleh ubah role member UPS menjadi admin_komisariat
        $this->actingAs($adminUps)->patch(route('users.update-role', $memberUps), [
            'role' => UserRole::AdminKomisariat->value,
        ])->assertSessionHas('success');
        $this->assertEquals(UserRole::AdminKomisariat, $memberUps->fresh()->role);

        // Ditolak mengubah role member komisariat lain atau admin korwil
        $this->actingAs($adminUps)->patch(route('users.update-role', $memberPhb), [
            'role' => UserRole::AdminKomisariat->value,
        ])->assertForbidden();
        $this->actingAs($adminUps)->patch(route('users.update-role', $korwilAdmin), [
            'role' => UserRole::Member->value,
        ])->assertForbidden();
    }

    public function test_regular_member_cannot_access_user_management(): void
    {
        $member = User::factory()->memberOf($this->ups)->create();

        $this->actingAs($member)->get(route('users.index'))->assertForbidden();
        $this->actingAs($member)->post(route('users.store'), [])->assertForbidden();
        $this->actingAs($member)->patch(route('users.update-role', $member), [])->assertForbidden();
    }

    public function test_production_seeder_seeds_four_official_komisariats_without_dummy_data(): void
    {
        \App\Models\Komisariat::query()->delete();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertEquals(['UIBN', 'UIN', 'UNIKAL', 'UPS'], Komisariat::orderBy('code')->pluck('code')->all());
        $this->assertDatabaseCount('events', 0);
        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseCount('event_tickets', 0);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['role' => UserRole::AdminKorwil->value]);
    }

    public function test_authenticated_user_can_change_password_with_valid_current_password(): void
    {
        $user = User::factory()->memberOf($this->ups)->create([
            'password' => \Illuminate\Support\Facades\Hash::make('OldPassword123'),
        ]);

        // Wrong current password rejected
        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'WrongPassword',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertSessionHasErrors('current_password');

        // Valid current password updates password
        $this->actingAs($user)
            ->put(route('profile.password'), [
                'current_password' => 'OldPassword123',
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPassword123', $user->fresh()->password));
    }
}

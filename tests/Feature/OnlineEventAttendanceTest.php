<?php

namespace Tests\Feature;

use App\Enums\AttendanceMethod;
use App\Enums\AttendanceStatus;
use App\Enums\Division;
use App\Enums\EventLevel;
use App\Enums\EventMode;
use App\Enums\EventStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OnlineEventAttendanceTest extends TestCase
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

    public function test_online_event_does_not_issue_qr_tickets_and_requires_notes_and_optional_or_required_proof(): void
    {
        Storage::fake('local');

        $korwilAdmin = User::factory()->adminKorwil()->create();
        $memberUps = User::factory()->memberOf($this->ups, Division::Komunikasi)->create();

        $this->actingAs($korwilAdmin)->post(route('events.store'), [
            'title' => 'Webinar Literasi QRIS',
            'level' => 'korwil',
            'mode' => 'online',
            'is_all_komisariats' => '1',
            'require_proof' => '1',
            'location' => 'Zoom Meeting',
            'meeting_url' => 'https://zoom.us/j/123456789',
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'status' => 'open',
            'token_code' => 'ZOOM99',
        ])->assertRedirect(route('events.manage'));

        $event = Event::where('token_code', 'ZOOM99')->firstOrFail();
        $this->assertEquals(EventMode::Online, $event->mode);
        $this->assertTrue($event->require_proof);
        $this->assertDatabaseCount('event_tickets', 0);

        // Dashboard dan daftar kegiatan menampilkan tombol presensi online dengan ekspresi Alpine terkompilasi valid
        $this->actingAs($memberUps)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Isi Presensi Online')
            ->assertSee('https://zoom.us/j/123456789')
            ->assertDontSee('@js(');

        $this->actingAs($memberUps)
            ->get(route('events.index'))
            ->assertOk()
            ->assertSee('Isi Presensi Online')
            ->assertDontSee('@js(');

        // Gagal jika tidak mengisi notes & bukti wajib
        $this->actingAs($memberUps)
            ->post(route('events.attend', $event), [
                'token_code' => 'ZOOM99',
                'notes' => 'pendek',
            ])
            ->assertSessionHasErrors(['notes', 'proof']);

        // Berhasil dengan token valid, ringkasan materi, dan screenshot
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('zoom-hadir.png', $tinyPng);
        $this->actingAs($memberUps)
            ->post(route('events.attend', $event), [
                'token_code' => 'zoom99',
                'notes' => 'Materi membahas percepatan adopsi QRIS lintas negara di wilayah Tegal.',
                'proof' => $file,
            ])
            ->assertSessionHas('success');

        $attendance = Attendance::where('event_id', $event->id)->where('user_id', $memberUps->id)->firstOrFail();
        $this->assertEquals(AttendanceStatus::Hadir, $attendance->status);
        $this->assertEquals(AttendanceMethod::Token, $attendance->method);
        $this->assertNotNull($attendance->proof_path);
        Storage::disk('local')->assertExists($attendance->proof_path);

        // Admin Korwil dapat melihat bukti kehadiran, sedangkan member dan admin komsat lain ditolak
        $this->actingAs($korwilAdmin)->get(route('events.proof', $attendance))->assertOk();
        $this->actingAs($memberUps)->get(route('events.proof', $attendance))->assertForbidden();

        $adminUin = User::factory()->adminKomisariat($this->uin)->create();
        $this->actingAs($adminUin)->get(route('events.proof', $attendance))->assertForbidden();
    }

    public function test_admin_can_refresh_online_event_token_and_old_token_stops_working(): void
    {
        $adminUps = User::factory()->adminKomisariat($this->ups)->create();
        $adminUin = User::factory()->adminKomisariat($this->uin)->create();
        $memberUps = User::factory()->memberOf($this->ups)->create();

        $event = Event::create([
            'title' => 'Rapat Online UPS',
            'level' => EventLevel::Komisariat,
            'mode' => EventMode::Online,
            'komisariat_id' => $this->ups->id,
            'require_proof' => false,
            'created_by' => $adminUps->id,
            'starts_at' => now()->addHour(),
            'token_code' => 'OLD123',
            'status' => EventStatus::Open,
        ]);

        // Admin komsat lain ditolak acak ulang token
        $this->actingAs($adminUin)->patch(route('events.refresh-token', $event))->assertForbidden();

        // Admin UPS acak ulang token
        $this->actingAs($adminUps)->patch(route('events.refresh-token', $event))->assertSessionHas('success');
        $newToken = $event->fresh()->token_code;
        $this->assertNotEquals('OLD123', $newToken);

        // Token lama gagal
        $this->actingAs($memberUps)
            ->post(route('events.attend', $event), [
                'token_code' => 'OLD123',
                'notes' => 'Ringkasan rapat koordinasi bulanan GenBI UPS.',
            ])
            ->assertSessionHas('error');

        // Token baru berhasil (tanpa wajib bukti karena require_proof = false)
        $this->actingAs($memberUps)
            ->post(route('events.attend', $event), [
                'token_code' => $newToken,
                'notes' => 'Ringkasan rapat koordinasi bulanan GenBI UPS.',
            ])
            ->assertSessionHas('success');
    }
}

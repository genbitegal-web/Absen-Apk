<?php

namespace Tests\Feature;

use App\Enums\Division;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    private Komisariat $ups;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ups = Komisariat::create([
            'code' => 'UPS',
            'name' => 'GenBI Komisariat UPS Tegal',
            'university' => 'Universitas Pancasakti Tegal',
            'is_active' => true,
        ]);
    }

    public function test_member_can_upload_and_view_profile_avatar_in_mobile_header(): void
    {
        Storage::fake('local');

        $member = User::factory()->memberOf($this->ups, Division::Komunikasi)->create([
            'name' => 'Siti Aisyah',
        ]);

        // Sebelum ada foto, header mobile menampilkan avatar inisial + link profil
        $before = $this->actingAs($member)->get(route('dashboard'));
        $before->assertOk()
            ->assertSee('Foto profil Siti Aisyah')
            ->assertSee('SA');

        // Upload foto profil
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $file = UploadedFile::fake()->createWithContent('avatar.png', $tinyPng);

        $this->actingAs($member)
            ->patch(route('profile.update'), [
                'name' => 'Siti Aisyah',
                'phone' => '08123456789',
                'avatar' => $file,
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertNotNull($member->avatar_path);
        Storage::disk('local')->assertExists($member->avatar_path);

        // Gambar avatar dapat diakses melalui route terautentikasi & tampil di dashboard
        $this->actingAs($member)
            ->get(route('users.avatar', $member))
            ->assertOk();

        $after = $this->actingAs($member)->get(route('dashboard'));
        $after->assertOk()
            ->assertSee(route('users.avatar', $member));

        // Hapus foto profil
        $oldPath = $member->avatar_path;
        $this->actingAs($member)
            ->patch(route('profile.update'), [
                'name' => 'Siti Aisyah',
                'remove_avatar' => '1',
            ])
            ->assertRedirect();

        $member->refresh();
        $this->assertNull($member->avatar_path);
        Storage::disk('local')->assertMissing($oldPath);
    }
}

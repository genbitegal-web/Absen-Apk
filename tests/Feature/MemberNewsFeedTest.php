<?php

namespace Tests\Feature;

use App\Enums\Division;
use App\Models\Komisariat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberNewsFeedTest extends TestCase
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

        Cache::flush();
    }

    public function test_member_dashboard_displays_latest_articles_from_main_portal_and_refreshes_automatically(): void
    {
        config(['services.genbi_portal.enabled' => true]);

        $initialHtml = $this->samplePortalHtml([
            [
                'slug' => 'edukasi-qris-umkm-tegal',
                'title' => 'GenBI UIBN Tegal Gelar Edukasi CBP Rupiah dan QRIS',
                'image' => '/assets/images/qris-umkm.jpg',
                'category' => 'Sosial',
                'date' => '01 Des 2026',
                'author' => 'Admin',
                'excerpt' => 'Kegiatan edukasi pembayaran digital untuk pelaku UMKM Tegal.',
            ],
        ]);

        $updatedHtml = $this->samplePortalHtml([
            [
                'slug' => 'artikel-terbaru-genbi-2026',
                'title' => 'Peluncuran Program Beasiswa Bank Indonesia 2026',
                'image' => '/assets/images/beasiswa-bi.jpg',
                'category' => 'Akademik',
                'date' => '02 Des 2026',
                'author' => 'Humas GenBI',
                'excerpt' => 'Artikel baru langsung muncul di dashboard anggota.',
            ],
        ]);

        Http::fake([
            'https://genbitegal.com/artikel*' => Http::sequence()
                ->push($initialHtml, 200)
                ->push($updatedHtml, 200),
            'https://genbitegal.com/agenda*' => Http::sequence()
                ->push($this->sampleAgendaHtml([
                    [
                        'day' => '10',
                        'month' => 'Des',
                        'year' => '2026',
                        'category' => 'Kegiatan',
                        'status' => '✓ Upcoming',
                        'title' => 'CBP INKLUSI',
                        'description' => 'Sosialisasi Cinta Bangga Paham Rupiah inklusif.',
                        'location' => 'UIN K.H. Abdurrahman Wahid Pekalongan',
                        'time' => '08:00-Selesai',
                    ],
                    [
                        'day' => '01',
                        'month' => 'Nov',
                        'year' => '2026',
                        'category' => 'Kegiatan',
                        'status' => 'Selesai',
                        'title' => 'Agenda Lampau Tidak Tampil',
                        'description' => 'Sudah lewat.',
                        'location' => 'Tegal',
                        'time' => '09:00',
                    ],
                ]), 200)
                ->push($this->sampleAgendaHtml([
                    [
                        'day' => '22',
                        'month' => 'Des',
                        'year' => '2026',
                        'category' => 'Workshop',
                        'status' => '✓ Upcoming',
                        'title' => 'GenBI Digital Summit 2026',
                        'description' => 'Agenda baru otomatis muncul setelah sinkronisasi.',
                        'location' => 'KPwBI Tegal',
                        'time' => '09:00-15:00',
                    ],
                ]), 200),
        ]);

        $member = User::factory()->memberOf($this->ups, Division::Komunikasi)->create();

        $firstResponse = $this->actingAs($member)->get(route('dashboard'));
        $firstResponse->assertOk()
            ->assertSee('Agenda Mendatang')
            ->assertSee('CBP INKLUSI')
            ->assertSee('UIN K.H. Abdurrahman Wahid Pekalongan')
            ->assertDontSee('Agenda Lampau Tidak Tampil')
            ->assertSee('Berita & Artikel Terbaru')
            ->assertSee('GenBI UIBN Tegal Gelar Edukasi CBP Rupiah dan QRIS')
            ->assertSee('https://genbitegal.com/artikel/edukasi-qris-umkm-tegal')
            ->assertSee('https://genbitegal.com/assets/images/qris-umkm.jpg');

        // Simulasikan sinkronisasi ulang setelah artikel & agenda baru terbit
        $refreshedResponse = $this->actingAs($member)->get(route('dashboard', ['refresh_news' => 1]));
        $refreshedResponse->assertOk()
            ->assertSee('GenBI Digital Summit 2026')
            ->assertSee('KPwBI Tegal')
            ->assertSee('Peluncuran Program Beasiswa Bank Indonesia 2026')
            ->assertSee('https://genbitegal.com/artikel/artikel-terbaru-genbi-2026')
            ->assertSee('Akademik');
    }

    public function test_member_dashboard_degrades_gracefully_when_main_portal_is_unreachable(): void
    {
        config(['services.genbi_portal.enabled' => true]);

        Http::fake([
            'https://genbitegal.com/artikel*' => Http::response('Server Error', 503),
            'https://genbitegal.com/agenda*' => Http::response('Server Error', 503),
        ]);

        $member = User::factory()->memberOf($this->ups, Division::Sdm)->create();

        $response = $this->actingAs($member)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Agenda mendatang dari genbitegal.com belum tersedia')
            ->assertSee('Berita dari genbitegal.com belum tersedia')
            ->assertSee('Buka genbitegal.com');
    }

    /**
     * @param  array<int, array<string, string>>  $items
     */
    private function sampleAgendaHtml(array $items): string
    {
        $cards = array_map(function (array $item): string {
            return <<<HTML
                <div style="opacity:0">
                    <div class="card-hover">
                        <div style="min-width:80px">
                            <div>{$item['day']}</div>
                            <div>{$item['month']}</div>
                            <div>{$item['year']}</div>
                        </div>
                        <div>
                            <div style="margin-bottom:8px">
                                <span>{$item['category']}</span>
                                <span>{$item['status']}</span>
                            </div>
                            <h3>{$item['title']}</h3>
                            <p>{$item['description']}</p>
                            <div>
                                <span><svg class="lucide lucide-map-pin"></svg>{$item['location']}</span>
                                <span><svg class="lucide lucide-clock"></svg>{$item['time']}</span>
                            </div>
                        </div>
                    </div>
                </div>
            HTML;
        }, $items);

        return '<!DOCTYPE html><html lang="id"><body>' . implode("\n", $cards) . '</body></html>';
    }

    /**
     * @param  array<int, array<string, string>>  $items
     */
    private function samplePortalHtml(array $items): string
    {
        $cards = array_map(function (array $item): string {
            return <<<HTML
                <article class="card-hover">
                    <div>
                        <img src="{$item['image']}" alt="{$item['title']}" />
                        <span class="badge-genbi">{$item['category']}</span>
                    </div>
                    <div>
                        <div>
                            <span><svg class="lucide lucide-calendar"></svg>{$item['date']}</span>
                            <span><svg class="lucide lucide-pen"></svg>{$item['author']}</span>
                        </div>
                        <a href="/artikel/{$item['slug']}">
                            <h2>{$item['title']}</h2>
                        </a>
                        <div style="-webkit-line-clamp:3">{$item['excerpt']}</div>
                    </div>
                </article>
            HTML;
        }, $items);

        return '<!DOCTYPE html><html lang="id"><body>' . implode("\n", $cards) . '</body></html>';
    }
}

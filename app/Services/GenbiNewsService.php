<?php

namespace App\Services;

use Composer\CaBundle\CaBundle;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class GenbiNewsService
{
    private const ARTICLES_CACHE_KEY = 'genbi_portal_articles_v1';

    private const ARTICLES_STALE_KEY = 'genbi_portal_articles_last_known_v1';

    private const AGENDAS_CACHE_KEY = 'genbi_portal_agendas_v1';

    private const AGENDAS_STALE_KEY = 'genbi_portal_agendas_last_known_v1';

    /**
     * Ambil daftar artikel terbaru dari web utama genbitegal.com dengan cache otomatis.
     *
     * @return Collection<int, array<string, string>>
     */
    public function latestArticles(int $limit = 4, bool $forceRefresh = false): Collection
    {
        $baseUrl = $this->portalBaseUrl();
        $url = (string) config('services.genbi_portal.articles_url', $baseUrl . '/artikel');

        return $this->cachedPortalItems(
            self::ARTICLES_CACHE_KEY,
            self::ARTICLES_STALE_KEY,
            $url,
            fn (string $html): Collection => $this->parseArticlesFromHtml($html, $baseUrl),
            $limit,
            $forceRefresh
        );
    }

    /**
     * Ambil daftar agenda mendatang dari web utama genbitegal.com dengan cache otomatis.
     *
     * @return Collection<int, array<string, string>>
     */
    public function upcomingAgendas(int $limit = 6, bool $forceRefresh = false): Collection
    {
        $baseUrl = $this->portalBaseUrl();
        $url = (string) config('services.genbi_portal.agenda_url', $baseUrl . '/agenda');

        return $this->cachedPortalItems(
            self::AGENDAS_CACHE_KEY,
            self::AGENDAS_STALE_KEY,
            $url,
            fn (string $html): Collection => $this->parseAgendasFromHtml($html, $baseUrl),
            $limit,
            $forceRefresh
        );
    }

    /**
     * Ubah HTML halaman artikel genbitegal.com menjadi koleksi artikel terstruktur.
     *
     * @return Collection<int, array<string, string>>
     */
    public function parseArticlesFromHtml(string $html, string $baseUrl): Collection
    {
        $xpath = $this->createXPath($html);
        if ($xpath === null) {
            return collect();
        }

        $articleNodes = $xpath->query('//article');
        if ($articleNodes === false || $articleNodes->length === 0) {
            return collect();
        }

        $articles = collect();
        $seenUrls = [];

        foreach ($articleNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $item = $this->extractArticleElement($xpath, $node, $baseUrl);
            if ($item === null || isset($seenUrls[$item['url']])) {
                continue;
            }

            $seenUrls[$item['url']] = true;
            $articles->push($item);
        }

        return $articles;
    }

    /**
     * Ubah HTML halaman agenda genbitegal.com menjadi koleksi agenda mendatang terstruktur.
     *
     * @return Collection<int, array<string, string>>
     */
    public function parseAgendasFromHtml(string $html, string $baseUrl): Collection
    {
        $xpath = $this->createXPath($html);
        if ($xpath === null) {
            return collect();
        }

        $cardNodes = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " card-hover ")]');
        if ($cardNodes === false || $cardNodes->length === 0) {
            return collect();
        }

        $agendas = collect();
        $seenKeys = [];

        foreach ($cardNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $item = $this->extractAgendaElement($xpath, $node, $baseUrl);
            if ($item === null) {
                continue;
            }

            $dedupeKey = mb_strtolower($item['day'] . '|' . $item['month'] . '|' . $item['year'] . '|' . $item['title']);
            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }

            $seenKeys[$dedupeKey] = true;
            $agendas->push($item);
        }

        return $agendas;
    }

    /**
     * Ambil, cache, dan fallback-kan koleksi data portal genbitegal.com.
     *
     * @param  callable(string): Collection<int, array<string, string>>  $parser
     * @return Collection<int, array<string, string>>
     */
    private function cachedPortalItems(
        string $cacheKey,
        string $staleKey,
        string $url,
        callable $parser,
        int $limit,
        bool $forceRefresh
    ): Collection {
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return collect($cached)->take($limit)->values();
        }

        $html = $this->fetchHtml($url);
        $items = $html !== null ? $parser($html) : collect();

        if ($items->isNotEmpty()) {
            $ttlSeconds = max(60, (int) config('services.genbi_portal.cache_ttl_seconds', 300));
            $payload = $items->all();
            Cache::put($cacheKey, $payload, now()->addSeconds($ttlSeconds));
            Cache::put($staleKey, $payload, now()->addHours(24));

            return $items->take($limit)->values();
        }

        $stale = Cache::get($staleKey);

        return is_array($stale)
            ? collect($stale)->take($limit)->values()
            : collect();
    }

    private function portalBaseUrl(): string
    {
        return rtrim((string) config('services.genbi_portal.base_url', 'https://genbitegal.com'), '/');
    }

    private function fetchHtml(string $url): ?string
    {
        if (! config('services.genbi_portal.enabled', true)) {
            return null;
        }

        try {
            $options = [];
            if (class_exists(CaBundle::class)) {
                $options['verify'] = CaBundle::getSystemCaRootBundlePath();
            }

            $response = Http::withOptions($options)
                ->withHeaders([
                    'User-Agent' => 'GenBI-Absen-Portal/1.0',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->connectTimeout(4)
                ->timeout(6)
                ->get($url);

            return $response->successful() ? $response->body() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function createXPath(string $html): ?DOMXPath
    {
        if (trim($html) === '') {
            return null;
        }

        $previousErrorSetting = libxml_use_internal_errors(true);

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOWARNING | LIBXML_NOERROR);

        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorSetting);

        return new DOMXPath($dom);
    }

    /**
     * Ekstrak metadata artikel dari satu elemen <article> genbitegal.com.
     *
     * @return array<string, string>|null
     */
    private function extractArticleElement(DOMXPath $xpath, DOMElement $article, string $baseUrl): ?array
    {
        $headingNode = $xpath->query('.//h2 | .//h3', $article)->item(0);
        $title = $headingNode ? $this->cleanText($headingNode->textContent) : '';

        $linkNode = $xpath->query('.//a[contains(@href, "/artikel/")]', $article)->item(0)
            ?? $xpath->query('.//a[@href]', $article)->item(0);
        $href = $linkNode instanceof DOMElement ? trim($linkNode->getAttribute('href')) : '';
        $url = $this->resolveUrl($href, $baseUrl);

        if ($title === '' || $url === '') {
            return null;
        }

        $imgNode = $xpath->query('.//img[@src]', $article)->item(0);
        $rawImageSrc = $imgNode instanceof DOMElement ? trim($imgNode->getAttribute('src')) : '';
        $imageUrl = $this->resolveImageUrl($rawImageSrc, $baseUrl);

        $categoryNode = $xpath->query('.//*[contains(@class, "badge-genbi")]', $article)->item(0);
        $category = $categoryNode ? $this->cleanText($categoryNode->textContent) : 'Berita GenBI';
        if ($category === '') {
            $category = 'Berita GenBI';
        }

        $dateNode = $xpath->query('.//*[contains(@class, "lucide-calendar")]/ancestor::span[1]', $article)->item(0);
        $publishedLabel = $dateNode ? $this->cleanText($dateNode->textContent) : '';

        $authorNode = $xpath->query('.//*[contains(@class, "lucide-pen")]/ancestor::span[1]', $article)->item(0);
        $author = $authorNode ? $this->cleanText($authorNode->textContent) : 'Admin GenBI';

        $excerptNode = $xpath->query('.//div[contains(@style, "-webkit-line-clamp")]', $article)->item(0)
            ?? $xpath->query('.//p', $article)->item(0);
        $excerpt = $excerptNode ? $this->cleanText($excerptNode->textContent) : '';

        return [
            'title' => $title,
            'url' => $url,
            'image_url' => $imageUrl,
            'category' => $category,
            'published_label' => $publishedLabel,
            'author' => $author !== '' ? $author : 'Admin GenBI',
            'excerpt' => $excerpt,
        ];
    }

    /**
     * Ekstrak metadata agenda mendatang dari satu kartu agenda genbitegal.com.
     *
     * @return array<string, string>|null
     */
    private function extractAgendaElement(DOMXPath $xpath, DOMElement $card, string $baseUrl): ?array
    {
        $titleNode = $xpath->query('.//h3', $card)->item(0);
        $title = $titleNode ? $this->cleanText($titleNode->textContent) : '';
        if ($title === '') {
            return null;
        }

        // Ambil komponen tanggal (hari, bulan, tahun) dari kotak tanggal kiri
        $dateParts = $xpath->query('.//div[contains(@style, "min-width:80px")]/div', $card);
        $day = $dateParts && $dateParts->length >= 1 ? $this->cleanText($dateParts->item(0)->textContent) : '';
        $month = $dateParts && $dateParts->length >= 2 ? $this->cleanText($dateParts->item(1)->textContent) : '';
        $year = $dateParts && $dateParts->length >= 3 ? $this->cleanText($dateParts->item(2)->textContent) : '';

        // Cek badge kategori & status (filter agar hanya agenda mendatang/upcoming yang tampil)
        $category = 'Kegiatan';
        $statusLabel = 'Upcoming';
        $badgeSpans = $xpath->query('.//div[contains(@style, "margin-bottom:8px")]/span', $card);
        if ($badgeSpans && $badgeSpans->length > 0) {
            $firstCategory = null;
            foreach ($badgeSpans as $span) {
                $text = $this->cleanText($span->textContent);
                if ($text === '') {
                    continue;
                }
                if (preg_match('/(selesai|berakhir|done|past|lewat)/i', $text)) {
                    return null;
                }
                if (preg_match('/upcoming|mendatang/i', $text)) {
                    $statusLabel = trim(str_replace('✓', '', $text)) ?: 'Upcoming';
                    continue;
                }
                $firstCategory ??= $text;
            }
            if ($firstCategory !== null) {
                $category = $firstCategory;
            }
        }

        $descNode = $xpath->query('.//p', $card)->item(0);
        $description = $descNode ? $this->cleanText($descNode->textContent) : '';

        $locationNode = $xpath->query('.//*[contains(@class, "lucide-map-pin")]/ancestor::span[1]', $card)->item(0);
        $location = $locationNode ? $this->cleanText($locationNode->textContent) : '';

        $timeNode = $xpath->query('.//*[contains(@class, "lucide-clock")]/ancestor::span[1]', $card)->item(0);
        $time = $timeNode ? $this->cleanText($timeNode->textContent) : '';

        $linkNode = $xpath->query('.//a[@href]', $card)->item(0);
        $href = $linkNode instanceof DOMElement ? trim($linkNode->getAttribute('href')) : '/agenda';
        $url = $this->resolveUrl($href !== '' ? $href : '/agenda', $baseUrl);

        return [
            'title' => $title,
            'day' => $day,
            'month' => $month,
            'year' => $year,
            'category' => $category,
            'status_label' => $statusLabel,
            'description' => $description,
            'location' => $location,
            'time' => $time,
            'url' => $url,
        ];
    }

    private function resolveImageUrl(string $src, string $baseUrl): string
    {
        if ($src === '') {
            return '';
        }

        // Tangani pola Next.js /_next/image?url=... jika aktif
        if (str_contains($src, '/_next/image')) {
            $query = parse_url($src, PHP_URL_QUERY);
            if (is_string($query)) {
                parse_str($query, $params);
                if (! empty($params['url']) && is_string($params['url'])) {
                    $src = $params['url'];
                }
            }
        }

        return $this->resolveUrl($src, $baseUrl);
    }

    private function resolveUrl(string $path, string $baseUrl): string
    {
        $path = trim($path);
        if ($path === '' || str_starts_with($path, 'javascript:')) {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
    }

    private function cleanText(string $value): string
    {
        $normalized = str_replace("\u{00A0}", ' ', html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return trim((string) preg_replace('/\s+/u', ' ', $normalized));
    }
}

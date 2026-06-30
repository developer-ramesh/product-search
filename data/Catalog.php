<?php
/**
 * Catalog
 *
 * Loads the home-goods product feed (4k items, intentionally messy),
 * caches it locally so we don't re-fetch on every request, normalizes
 * the dirty fields (string prices, stray whitespace, shouty titles,
 * null ratings, etc.), and provides search/filter/sort over the result.
 */
class Catalog
{
    const SOURCE_URL = 'https://media.downshift.app/hiring/founding-engineer/items.json';
    const CACHE_FILE = __DIR__ . '/items_cache.json';
    const CACHE_TTL  = 21600; // 6 hours

    /** @var array<int,array> normalized items, keyed by array index */
    private array $items = [];

    public function __construct()
    {
        $this->items = $this->loadNormalized();
    }

    /* ---------------------------------------------------------------
     * Loading + caching
     * ------------------------------------------------------------- */

    private function loadNormalized(): array
    {
        $raw = $this->loadRaw();
        $normalized = [];
        foreach ($raw as $item) {
            $normalized[] = $this->normalize($item);
        }
        return $normalized;
    }

    private function loadRaw(): array
    {
        if (is_file(self::CACHE_FILE) && (time() - filemtime(self::CACHE_FILE) < self::CACHE_TTL)) {
            $cached = json_decode((string) file_get_contents(self::CACHE_FILE), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $data = $this->fetchRemote();
        if ($data !== null) {
            @file_put_contents(self::CACHE_FILE, json_encode($data));
            return $data;
        }

        // Remote fetch failed - fall back to a stale cache if we have one,
        // otherwise an empty catalog (the UI will say so).
        if (is_file(self::CACHE_FILE)) {
            $cached = json_decode((string) file_get_contents(self::CACHE_FILE), true);
            if (is_array($cached)) {
                return $cached;
            }
        }

        return [];
    }

    private function fetchRemote(): ?array
    {
        $context = stream_context_create([
            'http' => ['timeout' => 8, 'header' => "User-Agent: product-search/1.0\r\n"],
            'ssl'  => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        $json = @file_get_contents(self::SOURCE_URL, false, $context);

        if ($json === false && function_exists('curl_init')) {
            $ch = curl_init(self::SOURCE_URL);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_USERAGENT => 'product-search/1.0',
            ]);
            $json = curl_exec($ch);
            curl_close($ch);
        }

        if (!$json) {
            return null;
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }

    /* ---------------------------------------------------------------
     * Normalization — the feed has several deliberate data quality issues
     * ------------------------------------------------------------- */

    private function normalize(array $item): array
    {
        $title = (string) ($item['title'] ?? '');
        $title = trim(preg_replace('/\s+/', ' ', $title));
        $title = $this->smartTitleCase($title);

        $price = $this->normalizePrice($item['price'] ?? null);
        $rating = $item['rating'] ?? null;
        $rating = is_numeric($rating) ? round((float) $rating, 1) : null;
        $reviews = (int) ($item['reviews'] ?? 0);

        $tags = array_values(array_filter(array_map(
            fn($t) => strtolower(trim((string) $t)),
            (array) ($item['tags'] ?? [])
        )));

        $description = trim((string) ($item['description'] ?? ''));

        return [
            'id'          => (int) ($item['id'] ?? 0),
            'title'       => $title !== '' ? $title : 'Untitled item',
            'brand'       => trim((string) ($item['brand'] ?? 'Unknown')),
            'category'    => trim((string) ($item['category'] ?? 'Other')),
            'tags'        => $tags,
            'price'       => $price,
            'rating'      => $rating,
            'reviews'     => $reviews,
            'inStock'     => (bool) ($item['inStock'] ?? false),
            'releasedAt'  => (string) ($item['releasedAt'] ?? ''),
            'image'       => $this->normalizeImage($item),
            'description' => $description !== '' ? $description : null,

            // Lowercase haystack used for fast search; built once here
            // instead of on every request.
            '_haystackTitle' => mb_strtolower($title),
            '_haystackBrand' => mb_strtolower((string) ($item['brand'] ?? '')),
            '_haystackCat'   => mb_strtolower((string) ($item['category'] ?? '')),
            '_haystackDesc'  => mb_strtolower($description),
            '_haystackTags'  => mb_strtolower(implode(' ', $tags)),
        ];
    }

    /** Fix "  VINTAGE OAK BIN " / "brushed oak task lamp" -> "Vintage Oak Bin" */
    private function smartTitleCase(string $title): string
    {
        if ($title === '') {
            return $title;
        }
        $isShouting = $title === mb_strtoupper($title);
        $isLower = $title === mb_strtolower($title);
        if ($isShouting || $isLower) {
            return mb_convert_case($title, MB_CASE_TITLE, 'UTF-8');
        }
        return $title;
    }

    /** Handles: 1234.5, "1,234.50", "  982.13", null, 0 (treated as "no price") */
    private function normalizePrice($raw): ?float
    {
        if ($raw === null) {
            return null;
        }
        if (is_string($raw)) {
            $raw = str_replace(',', '', trim($raw));
            if ($raw === '' || !is_numeric($raw)) {
                return null;
            }
            $raw = (float) $raw;
        }
        if (!is_numeric($raw)) {
            return null;
        }
        $val = (float) $raw;
        if ($val <= 0) {
            return null; // 0 / negative is bad data, treat as "price unavailable"
        }
        return round($val, 2);
    }

    private function normalizeImage(array $item): ?string
    {
        $img = $item['image'] ?? null;
        if (!is_string($img) || trim($img) === '') {
            return null;
        }
        return $img;
    }

    /* ---------------------------------------------------------------
     * Public read access
     * ------------------------------------------------------------- */

    public function all(): array
    {
        return $this->items;
    }

    public function categories(): array
    {
        $cats = [];
        foreach ($this->items as $i) {
            $cats[$i['category']] = true;
        }
        $list = array_keys($cats);
        sort($list, SORT_STRING | SORT_FLAG_CASE);
        return $list;
    }

    public function brands(): array
    {
        $brands = [];
        foreach ($this->items as $i) {
            $brands[$i['brand']] = true;
        }
        $list = array_keys($brands);
        sort($list, SORT_STRING | SORT_FLAG_CASE);
        return $list;
    }

    public function priceBounds(): array
    {
        $min = null;
        $max = null;
        foreach ($this->items as $i) {
            if ($i['price'] === null) continue;
            $min = $min === null ? $i['price'] : min($min, $i['price']);
            $max = $max === null ? $i['price'] : max($max, $i['price']);
        }
        return [floor($min ?? 0), ceil($max ?? 0)];
    }

    /* ---------------------------------------------------------------
     * Search
     * ------------------------------------------------------------- */

    /**
     * @param array{
     *   q?: string, category?: string, brand?: string, inStock?: bool,
     *   minPrice?: float, maxPrice?: float, minRating?: float,
     *   sort?: string, page?: int, perPage?: int
     * } $params
     */
    public function search(array $params): array
    {
        $q          = trim((string) ($params['q'] ?? ''));
        $category   = trim((string) ($params['category'] ?? ''));
        $brand      = trim((string) ($params['brand'] ?? ''));
        $inStockOnly = !empty($params['inStock']);
        $minPrice   = isset($params['minPrice']) && $params['minPrice'] !== '' ? (float) $params['minPrice'] : null;
        $maxPrice   = isset($params['maxPrice']) && $params['maxPrice'] !== '' ? (float) $params['maxPrice'] : null;
        $minRating  = isset($params['minRating']) && $params['minRating'] !== '' ? (float) $params['minRating'] : null;
        $sort       = (string) ($params['sort'] ?? 'relevance');
        $page       = max(1, (int) ($params['page'] ?? 1));
        $perPage    = max(1, min(60, (int) ($params['perPage'] ?? 24)));

        $tokens = $q === '' ? [] : preg_split('/\s+/', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY);

        $scored = [];
        foreach ($this->items as $item) {
            if ($category !== '' && strcasecmp($item['category'], $category) !== 0) continue;
            if ($brand !== '' && strcasecmp($item['brand'], $brand) !== 0) continue;
            if ($inStockOnly && !$item['inStock']) continue;
            if ($minPrice !== null && ($item['price'] === null || $item['price'] < $minPrice)) continue;
            if ($maxPrice !== null && ($item['price'] === null || $item['price'] > $maxPrice)) continue;
            if ($minRating !== null && ($item['rating'] === null || $item['rating'] < $minRating)) continue;

            $score = 0;
            if (!empty($tokens)) {
                $score = $this->scoreItem($item, $tokens, $q);
                if ($score <= 0) continue; // no match at all -> excluded
            }

            $scored[] = ['item' => $item, 'score' => $score];
        }

        $scored = $this->applySort($scored, $sort, !empty($tokens));

        $total = count($scored);
        $offset = ($page - 1) * $perPage;
        $pageSlice = array_slice($scored, $offset, $perPage);

        $results = array_map(function ($row) {
            return $this->publicItem($row['item']);
        }, $pageSlice);

        return [
            'results'    => $results,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => (int) ceil($total / $perPage),
        ];
    }

    private function scoreItem(array $item, array $tokens, string $rawQuery): float
    {
        $score = 0.0;
        $titleHay = $item['_haystackTitle'];

        // Whole-phrase bonuses against the title (feels "smart")
        if ($titleHay === mb_strtolower($rawQuery)) {
            $score += 100;
        } elseif (str_starts_with($titleHay, mb_strtolower($rawQuery))) {
            $score += 60;
        } elseif (str_contains($titleHay, mb_strtolower($rawQuery))) {
            $score += 35;
        }

        foreach ($tokens as $tok) {
            if (str_contains($titleHay, $tok)) {
                $score += 18;
                if (preg_match('/\b' . preg_quote($tok, '/') . '\b/u', $titleHay)) {
                    $score += 6; // whole-word match in title is stronger
                }
            }
            if (str_contains($item['_haystackBrand'], $tok)) $score += 9;
            if (str_contains($item['_haystackCat'], $tok))   $score += 8;
            if (in_array($tok, $item['_haystackTags'] !== '' ? explode(' ', $item['_haystackTags']) : [], true)) {
                $score += 10;
            } elseif (str_contains($item['_haystackTags'], $tok)) {
                $score += 4;
            }
            if (str_contains($item['_haystackDesc'], $tok)) $score += 3;
        }

        if ($score <= 0) {
            return 0;
        }

        // Small relevance-preserving quality nudges so genuinely good
        // products edge out near-duplicates with the same text score.
        if ($item['rating'] !== null) {
            $score += $item['rating'] * 0.6;
        }
        if ($item['inStock']) {
            $score += 1.5;
        }
        $score += min(3, log10(1 + $item['reviews']));

        return $score;
    }

    private function applySort(array $scored, string $sort, bool $hasQuery): array
    {
        switch ($sort) {
            case 'price-asc':
                usort($scored, fn($a, $b) => $this->priceOrInfinity($a) <=> $this->priceOrInfinity($b));
                break;
            case 'price-desc':
                usort($scored, fn($a, $b) => $this->priceOrInfinity($b) <=> $this->priceOrInfinity($a));
                break;
            case 'rating':
                usort($scored, fn($a, $b) => ($b['item']['rating'] ?? -1) <=> ($a['item']['rating'] ?? -1));
                break;
            case 'newest':
                usort($scored, fn($a, $b) => strcmp($b['item']['releasedAt'], $a['item']['releasedAt']));
                break;
            case 'relevance':
            default:
                if ($hasQuery) {
                    usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);
                } else {
                    // No query: lead with well-reviewed, in-stock, recent items
                    // so an empty search still feels curated rather than random.
                    usort($scored, function ($a, $b) {
                        $sa = ($a['item']['rating'] ?? 0) * 10 + min(5, log10(1 + $a['item']['reviews']))
                            + ($a['item']['inStock'] ? 2 : 0);
                        $sb = ($b['item']['rating'] ?? 0) * 10 + min(5, log10(1 + $b['item']['reviews']))
                            + ($b['item']['inStock'] ? 2 : 0);
                        return $sb <=> $sa;
                    });
                }
                break;
        }
        return $scored;
    }

    private function priceOrInfinity(array $row): float
    {
        return $row['item']['price'] ?? PHP_FLOAT_MAX;
    }

    /** Strip internal search-index fields before sending to the client. */
    private function publicItem(array $item): array
    {
        unset($item['_haystackTitle'], $item['_haystackBrand'], $item['_haystackCat'], $item['_haystackDesc'], $item['_haystackTags']);
        return $item;
    }
}

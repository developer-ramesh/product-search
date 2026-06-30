<?php
/**
 * GET /api/meta.php — facet data for building the filter UI.
 */
require_once __DIR__ . '/../data/Catalog.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $catalog = new Catalog();
    [$minPrice, $maxPrice] = $catalog->priceBounds();

    echo json_encode([
        'ok' => true,
        'data' => [
            'categories' => $catalog->categories(),
            'brands'     => $catalog->brands(),
            'minPrice'   => $minPrice,
            'maxPrice'   => $maxPrice,
            'totalItems' => count($catalog->all()),
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not load catalog metadata.']);
}

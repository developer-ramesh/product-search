<?php
/**
 * AJAX search endpoint.
 * GET /api/search.php?q=...&category=...&brand=...&inStock=1&minPrice=&maxPrice=&minRating=&sort=&page=
 */
require_once __DIR__ . '/../data/Catalog.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $catalog = new Catalog();

    $result = $catalog->search([
        'q'         => $_GET['q'] ?? '',
        'category'  => $_GET['category'] ?? '',
        'brand'     => $_GET['brand'] ?? '',
        'inStock'   => isset($_GET['inStock']) && $_GET['inStock'] === '1',
        'minPrice'  => $_GET['minPrice'] ?? null,
        'maxPrice'  => $_GET['maxPrice'] ?? null,
        'minRating' => $_GET['minRating'] ?? null,
        'sort'      => $_GET['sort'] ?? 'relevance',
        'page'      => $_GET['page'] ?? 1,
        'perPage'   => $_GET['perPage'] ?? 24,
    ]);

    echo json_encode([
        'ok'   => true,
        'data' => $result,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => 'Search failed. Please try again.',
    ]);
}

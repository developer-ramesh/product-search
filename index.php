<?php
/**
 * Product discovery page.
 * Server renders the shell; assets/app.js drives search via AJAX calls
 * to api/search.php and api/meta.php.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Find it — Home Goods Catalog</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="hero">
  <div class="hero-inner">
    <p class="eyebrow">Catalog · 4,000+ pieces for the home</p>
    <h1>Find it in the catalog</h1>
    <p class="hero-sub">Search by what it's made of, what it's for, or what it's called — we'll do the rest.</p>

    <div class="searchbar" role="search">
      <svg class="searchbar-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/>
        <path d="M21 21l-4.3-4.3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
      </svg>
      <input
        id="searchInput"
        type="text"
        autocomplete="off"
        spellcheck="false"
        placeholder="Try “oak lantern”, “linen”, or “bath mat under $50”…"
        aria-label="Search products">
      <button id="clearSearch" class="clear-btn" type="button" aria-label="Clear search" hidden>&times;</button>
    </div>

    <div id="quickTags" class="quick-tags" aria-label="Popular searches"></div>
  </div>
</header>

<main class="layout">

  <aside class="filters" aria-label="Filters">
    <div class="filters-head">
      <h2>Refine</h2>
      <button id="resetFilters" class="link-btn" type="button">Reset</button>
    </div>

    <div class="filter-group">
      <label for="categorySelect">Category</label>
      <select id="categorySelect">
        <option value="">All categories</option>
      </select>
    </div>

    <div class="filter-group">
      <label for="brandSelect">Brand</label>
      <select id="brandSelect">
        <option value="">All brands</option>
      </select>
    </div>

    <div class="filter-group">
      <span class="group-label">Price</span>
      <div class="price-row">
        <input id="minPrice" type="number" min="0" inputmode="numeric" placeholder="Min">
        <span class="price-sep">–</span>
        <input id="maxPrice" type="number" min="0" inputmode="numeric" placeholder="Max">
      </div>
    </div>

    <div class="filter-group">
      <span class="group-label">Minimum rating</span>
      <div class="rating-pills" id="ratingPills">
        <button type="button" class="pill active" data-rating="0">Any</button>
        <button type="button" class="pill" data-rating="3">3+</button>
        <button type="button" class="pill" data-rating="4">4+</button>
        <button type="button" class="pill" data-rating="4.5">4.5+</button>
      </div>
    </div>

    <div class="filter-group">
      <label class="checkbox-row" for="inStockOnly">
        <input id="inStockOnly" type="checkbox">
        <span>In stock only</span>
      </label>
    </div>
  </aside>

  <section class="results" aria-live="polite">
    <div class="results-bar">
      <p id="resultsSummary" class="results-summary">Loading catalog…</p>
      <div class="sort-row">
        <label for="sortSelect">Sort</label>
        <select id="sortSelect">
          <option value="relevance">Best match</option>
          <option value="rating">Top rated</option>
          <option value="newest">Newest</option>
          <option value="price-asc">Price: low to high</option>
          <option value="price-desc">Price: high to low</option>
        </select>
      </div>
    </div>

    <div id="grid" class="grid"></div>

    <div id="emptyState" class="empty-state" hidden>
      <p class="empty-title">Nothing matched that search.</p>
      <p class="empty-sub">Try fewer words, a different material, or clear a filter.</p>
    </div>

    <div id="errorState" class="empty-state" hidden>
      <p class="empty-title">Couldn't load the catalog.</p>
      <p class="empty-sub">The product feed might be unreachable right now. Try again in a moment.</p>
    </div>

    <div class="pagination" id="pagination" hidden>
      <button id="prevPage" type="button" class="page-btn">&larr; Prev</button>
      <span id="pageInfo" class="page-info"></span>
      <button id="nextPage" type="button" class="page-btn">Next &rarr;</button>
    </div>
  </section>

</main>

<div id="cardTemplate" hidden>
  <article class="card">
    <div class="card-media">
      <img loading="lazy" alt="">
      <span class="stock-flag">Out of stock</span>
    </div>
    <div class="card-body">
      <p class="card-eyebrow"></p>
      <h3 class="card-title"></h3>
      <div class="card-meta">
        <span class="card-rating"></span>
        <span class="card-reviews"></span>
      </div>
      <p class="card-price"></p>
    </div>
  </article>
</div>

<script src="assets/app.js"></script>
</body>
</html>

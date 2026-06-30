# Home Goods Product Search

A small PHP + vanilla JS product discovery page over the 4,000-item
catalog at `https://media.downshift.app/hiring/founding-engineer/items.json`.

## What it does

- **Search-as-you-type** (debounced AJAX, no page reloads) across title,
  brand, category, tags and description, with a relevance ranking that
  favors title matches, then brand/category/tag matches, with small
  boosts for well-reviewed, in-stock items so good results actually
  surface first.
- **Filters**: category, brand, price range, minimum rating, in-stock only.
- **Sorting**: best match, top rated, newest, price asc/desc.
- **Handles the feed's messy data** on the server before it ever reaches
  the browser: stray whitespace and SHOUTY/lowercase titles get fixed,
  prices arrive as numbers, `"1,234.56"` strings, `null`, or `0` and are
  all normalized into a clean `float|null`, missing images get a clean
  "no image" placeholder card instead of a broken `<img>`.
- **Caches the remote feed** server-side for 6 hours (`data/items_cache.json`)
  so repeated searches don't re-fetch/re-parse 4k rows on every keystroke.

## Run it

Requires PHP 8.0+ (uses `str_contains`/`str_starts_with`).

```bash
cd product-search
php -S localhost:8000
```

Then open `http://localhost:8000`.

The first request fetches and caches the catalog; if the remote feed is
ever unreachable, the app serves the last good cache instead of breaking.

## Structure

```
index.php              page shell (search bar, filters, results grid)
api/search.php          AJAX endpoint: search + filter + sort + paginate
api/meta.php             AJAX endpoint: category/brand lists for the filter dropdowns
data/Catalog.php         fetch/cache/normalize/search logic
data/items_cache.json    created on first run (gitignore this)
assets/style.css
assets/app.js            debounced search, filter state, rendering
```

## Notes on scope

This is intentionally a search/browse page, not a storefront — no cart,
no product detail page, no auth. The product-detail click-through and
"add to cart" affordances were left out on purpose to keep the surface
area small and the search experience itself sharp.

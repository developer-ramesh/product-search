(function () {
  'use strict';

  const els = {
    search: document.getElementById('searchInput'),
    clear: document.getElementById('clearSearch'),
    quickTags: document.getElementById('quickTags'),
    category: document.getElementById('categorySelect'),
    brand: document.getElementById('brandSelect'),
    minPrice: document.getElementById('minPrice'),
    maxPrice: document.getElementById('maxPrice'),
    ratingPills: document.getElementById('ratingPills'),
    inStock: document.getElementById('inStockOnly'),
    sort: document.getElementById('sortSelect'),
    reset: document.getElementById('resetFilters'),
    grid: document.getElementById('grid'),
    summary: document.getElementById('resultsSummary'),
    empty: document.getElementById('emptyState'),
    error: document.getElementById('errorState'),
    pagination: document.getElementById('pagination'),
    prev: document.getElementById('prevPage'),
    next: document.getElementById('nextPage'),
    pageInfo: document.getElementById('pageInfo'),
    template: document.getElementById('cardTemplate'),
  };

  const QUICK_TAGS = ['Oak', 'Linen', 'Lighting', 'Storage', 'Bath', 'Rattan', 'Outdoor', 'Vintage'];

  const state = {
    q: '',
    category: '',
    brand: '',
    minPrice: '',
    maxPrice: '',
    minRating: 0,
    inStock: false,
    sort: 'relevance',
    page: 1,
  };

  let requestToken = 0;
  let debounceTimer = null;

  /* ---------------- init ---------------- */

  function init() {
    renderQuickTags();
    bindEvents();
    loadMeta();
    runSearch();
  }

  function renderQuickTags() {
    els.quickTags.innerHTML = '';
    QUICK_TAGS.forEach((tag) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'quick-tag';
      btn.textContent = tag;
      btn.addEventListener('click', () => {
        els.search.value = tag;
        state.q = tag;
        state.page = 1;
        runSearch();
      });
      els.quickTags.appendChild(btn);
    });
  }

  function bindEvents() {
    els.search.addEventListener('input', () => {
      els.clear.hidden = els.search.value.length === 0;
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => {
        state.q = els.search.value.trim();
        state.page = 1;
        runSearch();
      }, 280);
    });

    els.clear.addEventListener('click', () => {
      els.search.value = '';
      els.clear.hidden = true;
      state.q = '';
      state.page = 1;
      runSearch();
      els.search.focus();
    });

    els.category.addEventListener('change', () => { state.category = els.category.value; state.page = 1; runSearch(); });
    els.brand.addEventListener('change', () => { state.brand = els.brand.value; state.page = 1; runSearch(); });
    els.sort.addEventListener('change', () => { state.sort = els.sort.value; state.page = 1; runSearch(); });
    els.inStock.addEventListener('change', () => { state.inStock = els.inStock.checked; state.page = 1; runSearch(); });

    [els.minPrice, els.maxPrice].forEach((input) => {
      input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
          state.minPrice = els.minPrice.value;
          state.maxPrice = els.maxPrice.value;
          state.page = 1;
          runSearch();
        }, 350);
      });
    });

    els.ratingPills.addEventListener('click', (e) => {
      const btn = e.target.closest('.pill');
      if (!btn) return;
      [...els.ratingPills.children].forEach((p) => p.classList.remove('active'));
      btn.classList.add('active');
      state.minRating = parseFloat(btn.dataset.rating) || 0;
      state.page = 1;
      runSearch();
    });

    els.reset.addEventListener('click', () => {
      state.q = ''; state.category = ''; state.brand = '';
      state.minPrice = ''; state.maxPrice = ''; state.minRating = 0;
      state.inStock = false; state.sort = 'relevance'; state.page = 1;

      els.search.value = '';
      els.clear.hidden = true;
      els.category.value = '';
      els.brand.value = '';
      els.minPrice.value = '';
      els.maxPrice.value = '';
      els.inStock.checked = false;
      els.sort.value = 'relevance';
      [...els.ratingPills.children].forEach((p) => p.classList.remove('active'));
      els.ratingPills.firstElementChild.classList.add('active');

      runSearch();
    });

    els.prev.addEventListener('click', () => {
      if (state.page > 1) { state.page -= 1; runSearch(true); }
    });
    els.next.addEventListener('click', () => {
      state.page += 1; runSearch(true);
    });
  }

  /* ---------------- data ---------------- */

  function loadMeta() {
    fetch('api/meta.php')
      .then((r) => r.json())
      .then((res) => {
        if (!res.ok) return;
        const { categories, brands } = res.data;
        fillSelect(els.category, categories);
        fillSelect(els.brand, brands);
      })
      .catch(() => { /* filters just stay at "All" — search still works */ });
  }

  function fillSelect(select, values) {
    values.forEach((v) => {
      const opt = document.createElement('option');
      opt.value = v;
      opt.textContent = v;
      select.appendChild(opt);
    });
  }

  function buildQuery() {
    const params = new URLSearchParams();
    if (state.q) params.set('q', state.q);
    if (state.category) params.set('category', state.category);
    if (state.brand) params.set('brand', state.brand);
    if (state.minPrice !== '') params.set('minPrice', state.minPrice);
    if (state.maxPrice !== '') params.set('maxPrice', state.maxPrice);
    if (state.minRating) params.set('minRating', state.minRating);
    if (state.inStock) params.set('inStock', '1');
    params.set('sort', state.sort);
    params.set('page', state.page);
    params.set('perPage', 24);
    return params.toString();
  }

  function runSearch(skipSkeleton) {
    const token = ++requestToken;
    if (!skipSkeleton) renderSkeleton();
    els.error.hidden = true;

    fetch('api/search.php?' + buildQuery())
      .then((r) => r.json())
      .then((res) => {
        if (token !== requestToken) return; // stale response, ignore
        if (!res.ok) throw new Error(res.error || 'Search failed');
        render(res.data);
      })
      .catch(() => {
        if (token !== requestToken) return;
        els.grid.innerHTML = '';
        els.empty.hidden = true;
        els.pagination.hidden = true;
        els.error.hidden = false;
        els.summary.textContent = 'Something went wrong.';
      });
  }

  /* ---------------- render ---------------- */

  function renderSkeleton() {
    els.grid.innerHTML = '';
    els.empty.hidden = true;
    els.error.hidden = true;
    els.pagination.hidden = true;
    for (let i = 0; i < 8; i++) {
      const card = els.template.content
        ? els.template.content.firstElementChild.cloneNode(true)
        : els.template.firstElementChild.cloneNode(true);
      card.classList.add('skeleton');
      card.querySelector('.card-media').classList.remove('no-image');
      card.querySelector('img').remove();
      card.querySelector('.stock-flag').remove();
      els.grid.appendChild(card);
    }
  }

  function render(data) {
    const { results, total, page, totalPages } = data;

    els.summary.innerHTML = total === 0
      ? 'No results'
      : `<strong>${total.toLocaleString()}</strong> ${total === 1 ? 'item' : 'items'} found`;

    els.grid.innerHTML = '';

    if (results.length === 0) {
      els.empty.hidden = false;
      els.pagination.hidden = true;
      return;
    }

    els.empty.hidden = true;

    const frag = document.createDocumentFragment();
    results.forEach((item) => frag.appendChild(buildCard(item)));
    els.grid.appendChild(frag);

    if (totalPages > 1) {
      els.pagination.hidden = false;
      els.prev.disabled = page <= 1;
      els.next.disabled = page >= totalPages;
      els.pageInfo.textContent = `Page ${page} of ${totalPages}`;
    } else {
      els.pagination.hidden = true;
    }

    window.scrollTo({ top: els.grid.offsetTop - 90, behavior: 'smooth' });
  }

  function buildCard(item) {
    const node = (els.template.content
      ? els.template.content.firstElementChild
      : els.template.firstElementChild).cloneNode(true);

    if (!item.inStock) node.classList.add('out-of-stock');

    const media = node.querySelector('.card-media');
    const img = node.querySelector('img');
    if (item.image) {
      img.src = item.image;
      img.alt = item.title;
    } else {
      img.remove();
      media.classList.add('no-image');
    }

    node.querySelector('.card-eyebrow').textContent = item.category;
    node.querySelector('.card-title').textContent = item.title;

    const ratingEl = node.querySelector('.card-rating');
    if (item.rating !== null) {
      ratingEl.textContent = `★ ${item.rating.toFixed(1)}`;
    } else {
      ratingEl.textContent = 'New';
      ratingEl.classList.add('none');
    }

    const reviewsEl = node.querySelector('.card-reviews');
    reviewsEl.textContent = item.reviews > 0
      ? `(${item.reviews.toLocaleString()})`
      : '';

    const priceEl = node.querySelector('.card-price');
    if (item.price !== null) {
      priceEl.textContent = '$' + item.price.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } else {
      priceEl.textContent = 'Price unavailable';
      priceEl.classList.add('unavailable');
    }

    return node;
  }

  document.addEventListener('DOMContentLoaded', init);
})();

/* ==========================================================================
   FlipPlay — FlipVerse: Logika Utama Aplikasi (Kitsu API)
   ==========================================================================
   File ini khusus untuk halaman flipverse.html.
   Fitur yang diimplementasikan:
   1. Fetch data anime dari Kitsu Public API (https://kitsu.io/api/edge/anime)
   2. Render data sebagai grid of cards (template literals + map)
   3. Unified Search — filter real-time berdasarkan judul (event: input)
   4. Aura-Based Discovery — filter berdasarkan vibe/mood (event: click)
   5. Loading state, Error message jika fetch gagal, Empty state, dan Retry
   ========================================================================== */

// =========================================================================
// 2. VARIABEL GLOBAL & DOM ELEMENTS
// =========================================================================
let allAnimeData = [];
let activeAura = 'all';
let searchQuery = '';

const animeGrid         = document.getElementById('anime-grid');
const loadingContainer  = document.getElementById('loading-container');
const errorContainer    = document.getElementById('error-container');
const emptyContainer    = document.getElementById('empty-container');
const searchInput       = document.getElementById('search-input');
const clearSearchBtn    = document.getElementById('clear-search');
const resultCount       = document.getElementById('result-count');
const activeFilterLabel = document.getElementById('active-filter-label');
const filterName        = document.getElementById('filter-name');
const retryBtn          = document.getElementById('retry-btn');
const auraContainer     = document.getElementById('aura-container');

// Mapping Aura Button Label
const AURA_LABELS = {
  'all': 'Semua',
  'high-energy': '🔥 High Energy',
  'melancholy': '💜 Melancholy',
  'binge-mode': '📺 Binge Mode',
  'mind-bender': '🧠 Mind Bender',
  'cozy-vibes': '☕ Cozy Vibes'
};

// =========================================================================
// 3. FUNGSI HELPER MENENTUKAN AURA DATA DARI KITSU API
// -------------------------------------------------------------------------
// Menganalisis rating, episode, dan sinopsis anime untuk menetapkan kategori aura
// =========================================================================
function determineAuras(anime, episodeCount, synopsis) {
  const text = (synopsis + ' ' + (anime.subtype || '')).toLowerCase();
  const auras = [];

  // Binge Mode jika episode > 24
  if (episodeCount > 24) {
    auras.push('binge-mode');
  }

  // High Energy: action, war, fight, battle, adventure
  if (/action|battle|war|fight|adventure|superhero|shounen|demon/i.test(text)) {
    auras.push('high-energy');
  }

  // Melancholy: drama, tragedy, sad, cry, loss, tear, death
  if (/drama|tragedy|death|emotional|romance|sad|melancholy/i.test(text)) {
    auras.push('melancholy');
  }

  // Mind Bender: mystery, psychological, thriller, sci-fi, time
  if (/mystery|psychological|thriller|sci-fi|time|mind|detective|science/i.test(text)) {
    auras.push('mind-bender');
  }

  // Cozy Vibes: comedy, slice of life, cute, school, warm
  if (/comedy|slice of life|school|friendship|peace|family|relax/i.test(text)) {
    auras.push('cozy-vibes');
  }

  // Jika belum punya aura, beri default berdasarkan rating/tipe
  if (auras.length === 0) {
    auras.push('high-energy');
  }

  return auras;
}

// =========================================================================
// 4. FUNGSI VIEW STATES (Loading, Error, Empty)
// =========================================================================
function showLoading() {
  loadingContainer.classList.remove('hidden');
  animeGrid.classList.add('hidden');
  errorContainer.classList.add('hidden');
  emptyContainer.classList.add('hidden');

  // Generate 10 skeleton shimmer cards menggunakan Array.from & map()
  const skeletons = Array.from({ length: 10 }).map(() => `
    <div class="rounded-2xl overflow-hidden bg-card border border-custom">
      <div class="skeleton w-full" style="height: 260px;"></div>
      <div class="p-4 space-y-3">
        <div class="skeleton h-4 w-3/4"></div>
        <div class="skeleton h-3 w-1/2"></div>
        <div class="flex gap-2">
          <div class="skeleton h-5 w-14 rounded-full"></div>
          <div class="skeleton h-5 w-14 rounded-full"></div>
        </div>
      </div>
    </div>
  `).join('');

  loadingContainer.innerHTML = skeletons;
}

function showError(message) {
  loadingContainer.classList.add('hidden');
  animeGrid.classList.add('hidden');
  emptyContainer.classList.add('hidden');
  errorContainer.classList.remove('hidden');
  document.getElementById('error-message').textContent = message;
}

function showEmpty() {
  loadingContainer.classList.add('hidden');
  animeGrid.classList.remove('hidden');
  emptyContainer.classList.remove('hidden');
  errorContainer.classList.add('hidden');
  animeGrid.innerHTML = '';
}

// =========================================================================
// 5. FETCH DATA DARI KITSU API (+ Fallback Support)
// -------------------------------------------------------------------------
// Menggunakan Fetch API dengan timeout controller
// =========================================================================
async function fetchAnimeData() {
  showLoading();

  try {
    // Setup timeout 6 detik
    const controller = new AbortController();
    const timeoutId = setTimeout(() => controller.abort(), 6000);

    // Kitsu API endpoint untuk anime terpopuler
    const url = 'https://kitsu.io/api/edge/anime?page[limit]=20&sort=-user_count';
    const response = await fetch(url, {
      signal: controller.signal,
      headers: {
        'Accept': 'application/vnd.api+json',
        'Content-Type': 'application/vnd.api+json'
      }
    });

    clearTimeout(timeoutId);

    if (!response.ok) {
      throw new Error(`Kitsu API error: ${response.status}`);
    }

    // Jeda buatan 800ms agar animasi loading skeleton terlihat jelas saat demo di localhost
    await new Promise(resolve => setTimeout(resolve, 800));

    const json = await response.json();

    if (json.data && json.data.length > 0) {
      allAnimeData = json.data.map(item => {
        const attr = item.attributes || {};
        const title = attr.canonicalTitle || attr.titles?.en || attr.titles?.en_jp || 'Judul Anime';
        const japaneseTitle = attr.titles?.ja_jp || '';
        const posterImage = attr.posterImage?.large || attr.posterImage?.medium || attr.posterImage?.original || '';
        
        // Kitsu score rating biasanya skala 0-100 (misal 84.50) -> konversi ke skala 10
        let score = 'N/A';
        if (attr.averageRating) {
          score = (parseFloat(attr.averageRating) / 10).toFixed(1);
        }

        const episodeCount = attr.episodeCount || 12;
        const subtype = (attr.subtype || 'TV').toUpperCase();
        const synopsis = attr.synopsis || 'Sinopsis tidak tersedia.';
        const auras = determineAuras(attr, episodeCount, synopsis);

        return {
          id: item.id,
          title: title,
          japaneseTitle: japaneseTitle,
          posterImage: posterImage,
          score: score,
          subtype: subtype,
          episodeCount: episodeCount,
          ageRating: attr.ageRating || 'PG',
          synopsis: synopsis,
          aura: auras
        };
      });

      renderCards(allAnimeData);
    } else {
      throw new Error('Data anime tidak ditemukan dari server API.');
    }

  } catch (error) {
    console.error('Fetch Error:', error);
    const message = error.name === 'AbortError'
      ? 'Permintaan data melebihi batas waktu (Request Timeout). Periksa koneksi internet Anda.'
      : (error.message || 'Gagal mengambil data dari server API.');
    showError(message);
  }
}

// =========================================================================
// 6. RENDER CARDS DENGAN TEMPLATE LITERALS & MAP
// =========================================================================
function renderCards(animeList) {
  loadingContainer.classList.add('hidden');
  errorContainer.classList.add('hidden');

  resultCount.textContent = animeList.length;

  if (animeList.length === 0) {
    showEmpty();
    return;
  }

  emptyContainer.classList.add('hidden');
  animeGrid.classList.remove('hidden');

  // Menggunakan Array map() + Template Literals
  const cardsHTML = animeList.map((anime, index) => {
    const scoreNum = parseFloat(anime.score) || 0;
    const scoreColor = scoreNum >= 8.5 ? 'text-green-400' : scoreNum >= 7.0 ? 'text-yellow-400' : 'text-purple-400';
    const scoreBg    = scoreNum >= 8.5 ? 'bg-green-500/10' : scoreNum >= 7.0 ? 'bg-yellow-500/10' : 'bg-purple-500/10';

    // Format badge aura
    const auraBadges = anime.aura.slice(0, 2).map(a => {
      const label = AURA_LABELS[a] || a;
      return `<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-primary-custom/10 text-primary-custom">${label}</span>`;
    }).join('');

    return `
      <article
        class="anime-card rounded-2xl overflow-hidden bg-card border border-custom cursor-pointer group animate-fade-in-up"
        style="animation-delay: ${index * 0.04}s; opacity: 0;"
        title="${anime.title}"
      >
        <!-- Cover Art -->
        <figure class="relative overflow-hidden" style="aspect-ratio: 3/4;">
          <img
            src="${anime.posterImage}"
            alt="${anime.title}"
            class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
            loading="lazy"
            onerror="this.src='https://images.unsplash.com/photo-1578632767115-351597cf2477?w=400&q=80'"
          >
          <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>

          <!-- Badge Subtype -->
          <span class="absolute top-2 left-2 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider bg-black/60 text-white backdrop-blur-sm">
            ${anime.subtype}
          </span>

          <!-- Badge Skor -->
          <span class="absolute top-2 right-2 px-2.5 py-1 rounded-lg text-xs font-bold ${scoreBg} ${scoreColor} backdrop-blur-sm flex items-center gap-1">
            <i class="fa-solid fa-star text-[10px]"></i> ${anime.score}
          </span>

          <!-- Sinopsis Hover -->
          <div class="absolute bottom-0 left-0 right-0 p-3 translate-y-full group-hover:translate-y-0 transition-transform duration-300">
            <p class="text-white text-xs leading-relaxed line-clamp-3">${anime.synopsis}</p>
          </div>
        </figure>

        <!-- Informasi Konten -->
        <div class="p-3">
          <h3 class="font-bold text-sm leading-tight mb-2 line-clamp-2 text-main-color group-hover:text-primary-custom transition-colors">
            ${anime.title}
          </h3>
          <div class="flex items-center justify-between">
            <div class="flex flex-wrap gap-1">
              ${auraBadges}
            </div>
            <span class="text-[10px] text-muted-color font-medium">
              <i class="fa-solid fa-film mr-1"></i>${anime.episodeCount} eps
            </span>
          </div>
        </div>
      </article>
    `;
  }).join('');

  animeGrid.innerHTML = cardsHTML;
}

// =========================================================================
// 7. FILTER & UNIFIED SEARCH
// -------------------------------------------------------------------------
// Menggunakan Array filter()
// =========================================================================
function applyFilters() {
  let filtered = allAnimeData;

  // 1. Filter Aura
  if (activeAura !== 'all') {
    filtered = filtered.filter(anime => anime.aura && anime.aura.includes(activeAura));
  }

  // 2. Filter Search Input (Real-time)
  if (searchQuery.trim() !== '') {
    const q = searchQuery.toLowerCase();
    filtered = filtered.filter(anime => {
      const mainTitle = (anime.title || '').toLowerCase();
      const jpTitle   = (anime.japaneseTitle || '').toLowerCase();
      return mainTitle.includes(q) || jpTitle.includes(q);
    });
  }

  // Render hasil
  renderCards(filtered);

  // Update status label
  if (activeAura !== 'all') {
    activeFilterLabel.classList.remove('hidden');
    filterName.textContent = AURA_LABELS[activeAura] || activeAura;
  } else {
    activeFilterLabel.classList.add('hidden');
  }
}

// =========================================================================
// 8. EVENT HANDLERS
// =========================================================================

// Event Handler: Search Input
searchInput.addEventListener('input', function (e) {
  searchQuery = e.target.value;

  if (searchQuery.length > 0) {
    clearSearchBtn.classList.remove('hidden');
  } else {
    clearSearchBtn.classList.add('hidden');
  }

  applyFilters();
});

// Event Handler: Clear Search ButtonF
clearSearchBtn.addEventListener('click', function () {
  searchInput.value = '';
  searchQuery = '';
  clearSearchBtn.classList.add('hidden');
  applyFilters();
  searchInput.focus();
});

// Event Handler: Aura Buttons (Event Delegation)
auraContainer.addEventListener('click', function (e) {
  const btn = e.target.closest('.aura-btn');
  if (!btn) return;

  activeAura = btn.dataset.aura;

  // Update tombol aktif
  auraContainer.querySelectorAll('.aura-btn').forEach(b => {
    b.classList.remove('active');
    b.classList.add('text-muted-color');
  });
  btn.classList.add('active');
  btn.classList.remove('text-muted-color');

  applyFilters();
});

// Event Handler: Retry Button
retryBtn.addEventListener('click', function () {
  fetchAnimeData();
});

// =========================================================================
// 9. INISIALISASI
// =========================================================================
fetchAnimeData();
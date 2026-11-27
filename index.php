<?php
require_once 'storage.php';

$books   = getBooks();
$members = getMembers();
$loans   = getLoans();
$status  = $_GET['status'] ?? '';

// Splash screen otomatis dilewati jika baru selesai simpan/hapus data atau pindah dari menu lain
$showSplash = ($status === '' && empty($_GET['skip_splash']));

$statusMessages = [
    'added'           => 'Buku baru berhasil ditambahkan.',
    'updated'         => 'Data buku berhasil diperbarui.',
    'deleted'         => 'Buku berhasil dihapus.',
    'borrowed_delete' => 'Gagal menghapus: masih ada salinan buku yang sedang dipinjam.',
    'invalid_stock'   => 'Gagal menyimpan: stok tersedia tidak boleh melebihi stok total atau kurang dari jumlah dipinjam.',
    'invalid'         => 'Gagal menyimpan: pastikan semua kolom wajib sudah terisi.'
];

$categories = [
    'Fiksi',
    'Non-Fiksi',
    'Referensi / Akademik',
    'Komik / Novel Grafis',
    'Biografi',
    'Ensiklopedia',
    'Majalah / Jurnal'
];

// Ambil maksimal 4 buku terbaru untuk section Rekomendasi
$recommendedBooks = array_slice(array_reverse($books, true), 0, 4, true);
$tileClasses = ['tile-sage', 'tile-yellow', 'tile-gray', 'tile-brown'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Katalog Buku - Perpustakaan</title>
  <link rel="stylesheet" href="style.css?v=<?= time() ?>" />
</head>
<body class="<?= $showSplash ? 'splash-active' : '' ?>">

<?php if ($showSplash): ?>
<!-- ==================== SPLASH SCREEN AWAL ==================== -->
<div id="splashScreen" class="splash-screen" role="dialog" aria-modal="true" aria-label="Selamat Datang di Perpustakaan">
  <div class="splash-grid-bg"></div>
  <div class="splash-orb splash-orb-blue"></div>
  <div class="splash-orb splash-orb-gold"></div>

  <div class="splash-particles">
    <span></span><span></span><span></span><span></span><span></span>
  </div>

  <div class="splash-content">
    <!-- Emblem Buku 3D Animatif -->
    <div class="splash-emblem-wrap">
      <div class="splash-ring-outer"></div>
      <div class="splash-ring-inner"></div>
      <div class="splash-book-3d" aria-hidden="true">
        <div class="book-cover-left"></div>
        <div class="book-spine"></div>
        <div class="book-cover-right"></div>
        <div class="book-page-flip page-1"></div>
        <div class="book-page-flip page-2"></div>
        <div class="book-page-flip page-3"></div>
      </div>
    </div>

    <div class="splash-badge">
      <span class="splash-badge-dot"></span>
      <span>Sistem Manajemen Perpustakaan</span>
    </div>

    <h1 class="splash-title">Perpustakaan Digital</h1>
    <p class="splash-subtitle">
      Kelola katalog koleksi buku, data keanggotaan, dan sirkulasi peminjaman dalam satu ruang kerja yang cepat dan terpadu.
    </p>

    <div class="splash-stats-row">
      <div class="splash-stat-pill">
        <strong><?= count($books) ?></strong> Judul Buku
      </div>
      <div class="splash-stat-pill">
        <strong><?= count($members) ?></strong> Anggota
      </div>
      <div class="splash-stat-pill">
        <strong><?= count($loans) ?></strong> Peminjaman
      </div>
    </div>

    <div class="splash-cta-wrap">
      <button type="button" id="enterAppBtn" class="btn-splash-enter">
        <span>Masuk ke Perpustakaan</span>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
          <line x1="5" y1="12" x2="19" y2="12"></line>
          <polyline points="12 5 19 12 12 19"></polyline>
        </svg>
      </button>
      <span class="splash-key-hint">Atau tekan tombol <kbd>Enter</kbd></span>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="app-layout">
  <!-- ==================== 1. SIDEBAR KIRI ==================== -->
  <aside class="sidebar">
    <div class="sidebar-top">
      <a href="index.php" class="brand-logo" title="Kembali ke Katalog Buku">
        <span class="brand-badge">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
        </span>
        <span class="brand-name">Perpustakaan</span>
      </a>

      <nav class="sidebar-nav">
        <a href="menu/peminjaman.php" class="nav-item">
          <span class="nav-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
          </span>
          <span>Peminjaman</span>
        </a>

        <a href="menu/anggota.php" class="nav-item">
          <span class="nav-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
          </span>
          <span>Anggota</span>
        </a>
      </nav>
    </div>
  </aside>

  <!-- ==================== 2. AREA UTAMA ==================== -->
  <div class="main-wrapper">
    <!-- TOPBAR -->
    <header class="topbar">
      <div class="search-box">
        <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
        <input type="text" id="catalogSearchInput" class="search-input" placeholder="Cari judul buku atau pengarang..." />
      </div>

      <div class="topbar-actions">
        <button id="openBookModalBtn" type="button" class="btn-add-book">+ Tambah Buku</button>
      </div>
    </header>

    <!-- CONTENT SPLIT -->
    <div class="content-split">
      <!-- KOLOM TENGAH -->
      <main class="catalog-area">
        <?php if (isset($statusMessages[$status])): ?>
          <?php $isError = in_array($status, ['invalid', 'invalid_stock', 'borrowed_delete'], true); ?>
          <div class="alert-banner <?= $isError ? 'alert-error' : 'alert-success' ?>">
            <span><?= htmlspecialchars($statusMessages[$status], ENT_QUOTES, 'UTF-8') ?></span>
            <a href="index.php" class="alert-close" title="Tutup">&times;</a>
          </div>
        <?php endif; ?>

        <!-- KARTU 1: REKOMENDASI (4 BUKU TERBARU) -->
        <?php if (count($recommendedBooks) > 0): ?>
        <section class="white-panel">
          <div class="panel-header">
            <h2 class="panel-title">Rekomendasi</h2>
            <span class="btn-see-all">Total <?= count($books) ?> Judul</span>
          </div>

          <div class="recommended-grid">
            <?php $slotCounter = 0; ?>
            <?php foreach ($recommendedBooks as $origIndex => $book): ?>
              <?php
                $stokTotal    = (int) ($book['stok_total'] ?? 1);
                $stokTersedia = (int) ($book['stok_tersedia'] ?? $stokTotal);
                $isAvailable  = $stokTersedia > 0;
                $tileClass    = $tileClasses[$slotCounter % 4];
                $slotCounter++;
                $bookJson     = htmlspecialchars(json_encode($book, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              ?>
              <article
                class="book-slot js-book-item"
                data-book="<?= $bookJson ?>"
                data-book-id="<?= (int) $book['id'] ?>"
                data-card-num="<?= $origIndex + 1 ?>"
              >
                <div class="tile-box <?= $tileClass ?>">
                  <span class="stock-tag <?= $isAvailable ? 'stock-tag-ok' : 'stock-tag-empty' ?>">
                    <?= $stokTersedia ?>/<?= $stokTotal ?>
                  </span>
                  <div class="mini-book-cover">
                    <?php if (!empty($book['cover']) && file_exists(__DIR__ . '/' . $book['cover'])): ?>
                      <img src="<?= htmlspecialchars($book['cover'], ENT_QUOTES, 'UTF-8') ?>" alt="Cover <?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?>" class="cover-image" />
                    <?php else: ?>
                      <span class="cover-placeholder-text">Cover</span>
                      <span class="cover-placeholder-num"><?= $origIndex + 1 ?></span>
                    <?php endif; ?>
                  </div>
                </div>
                <h3 class="slot-title"><?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p class="slot-author"><?= htmlspecialchars($book['pengarang'], ENT_QUOTES, 'UTF-8') ?></p>
              </article>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <!-- KARTU 2: KATEGORI (SEMUA BUKU + PAGINATION 10 BUKU/HALAMAN) -->
        <section class="white-panel" id="catalogSection">
          <div class="panel-header">
            <h2 class="panel-title">Kategori</h2>
          </div>

          <div class="category-pills" id="catalogCategoryTabs">
            <button type="button" class="cat-pill active" data-category="all">Semua</button>
            <?php foreach ($categories as $cat): ?>
              <button type="button" class="cat-pill" data-category="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>
              </button>
            <?php endforeach; ?>
          </div>

          <div id="bookGrid" class="category-grid">
            <?php if (count($books) === 0): ?>
              <p class="empty-state">Belum ada buku di katalog. Klik tombol <strong>+ Tambah Buku</strong> di kanan atas untuk menambahkan buku pertama.</p>
            <?php else: ?>
              <?php foreach ($books as $index => $book): ?>
                <?php
                  $stokTotal    = (int) ($book['stok_total'] ?? 1);
                  $stokTersedia = (int) ($book['stok_tersedia'] ?? $stokTotal);
                  $isAvailable  = $stokTersedia > 0;
                  $bookJson     = htmlspecialchars(json_encode($book, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                  $searchAttr   = htmlspecialchars(mb_strtolower(($book['judul'] ?? '') . ' ' . ($book['pengarang'] ?? '')), ENT_QUOTES, 'UTF-8');
                ?>
                <article
                  class="cat-slot js-book-item"
                  data-book="<?= $bookJson ?>"
                  data-book-id="<?= (int) $book['id'] ?>"
                  data-card-num="<?= $index + 1 ?>"
                  data-category="<?= htmlspecialchars($book['kategori'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                  data-search="<?= $searchAttr ?>"
                >
                  <div class="cat-cover-box">
                    <span class="stock-tag <?= $isAvailable ? 'stock-tag-ok' : 'stock-tag-empty' ?>">
                      <?= $isAvailable ? "{$stokTersedia}/{$stokTotal}" : "Habis" ?>
                    </span>
                    <?php if (!empty($book['cover']) && file_exists(__DIR__ . '/' . $book['cover'])): ?>
                      <img src="<?= htmlspecialchars($book['cover'], ENT_QUOTES, 'UTF-8') ?>" alt="Cover <?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?>" class="cover-image" />
                    <?php else: ?>
                      <span class="cover-placeholder-text">Cover</span>
                      <span class="cover-placeholder-num"><?= $index + 1 ?></span>
                    <?php endif; ?>
                  </div>
                  <h4 class="slot-title"><?= htmlspecialchars($book['judul'], ENT_QUOTES, 'UTF-8') ?></h4>
                  <p class="slot-author"><?= htmlspecialchars($book['pengarang'], ENT_QUOTES, 'UTF-8') ?></p>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <!-- BAR PAGINATION (MUNCUL OTOMATIS JIKA DATA > 10) -->
          <div id="catalogPagination" class="pagination-bar hidden">
            <span id="paginationInfo" class="pagination-info"></span>
            <div id="paginationControls" class="pagination-controls"></div>
          </div>
        </section>
      </main>

      <!-- ==================== 3. PANEL DETAIL KANAN (MUNCUL SAAT KLIK BUKU) ==================== -->
      <aside id="detailSidebar" class="detail-sidebar hidden">
        <div class="detail-top">
          <div class="detail-sidebar-header">
            <span class="detail-sidebar-label">Detail Buku</span>
            <button type="button" id="closeDetailSidebarBtn" class="btn-close-detail" title="Tutup Detail">&times;</button>
          </div>

          <div class="detail-cover-stage">
            <div id="rightCoverPreview" class="detail-book-frame">
              <span class="cover-placeholder-text">Cover Buku</span>
            </div>
          </div>

          <h2 id="rightBookTitle" class="detail-book-title">-</h2>
          <p id="rightBookAuthor" class="detail-book-author">-</p>
          <span id="rightBookCategory" class="detail-category-chip">-</span>

          <div class="detail-stats">
            <div class="stat-col">
              <span id="rightBookYear" class="stat-value">-</span>
              <span class="stat-label">Tahun</span>
            </div>
            <div class="stat-col">
              <span id="rightBookTotal" class="stat-value">0</span>
              <span class="stat-label">Stok Total</span>
            </div>
            <div class="stat-col">
              <span id="rightBookAvail" class="stat-value">0</span>
              <span class="stat-label">Tersedia</span>
            </div>
          </div>

          <div id="rightBookGenres" class="detail-genres-wrap"></div>
          <p id="rightBookSynopsis" class="detail-description">-</p>
        </div>

        <div class="detail-bottom">
          <button type="button" id="openEditModalBtn" class="btn-detail-primary">
            <span>Update Buku</span>
          </button>
          <form id="deleteBookForm" action="aksi/hapus_buku.php" method="POST">
            <input type="hidden" name="id" id="deleteBookId" />
            <button type="submit" class="btn-detail-danger">Hapus Buku</button>
          </form>
        </div>
      </aside>
    </div>
  </div>
</div>

<!-- ==================== MODAL 1: TAMBAH BUKU ==================== -->
<div id="bookModal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title">Tambah Buku Baru</h3>
      <button type="button" id="closeModalBtn" class="modal-close">&times;</button>
    </div>
    <form id="addBookForm" action="aksi/tambah_buku.php" method="POST" enctype="multipart/form-data">
      <div class="form-group">
        <label class="form-label" for="inputBookCover">Cover Buku <span class="label-optional">(Opsional)</span></label>
        <input type="file" id="inputBookCover" name="cover" class="form-input form-file" accept="image/jpeg,image/png" />
        <p class="form-hint">Hanya mendukung format gambar PNG dan JPG.</p>
      </div>
      <div class="form-group">
        <label class="form-label" for="inputBookTitle">Nama Buku *</label>
        <input type="text" id="inputBookTitle" name="judul" class="form-input" required placeholder="Contoh: Laskar Pelangi" />
      </div>
      <div class="form-group">
        <label class="form-label" for="inputBookAuthor">Pengarang *</label>
        <input type="text" id="inputBookAuthor" name="pengarang" class="form-input" required placeholder="Contoh: Andrea Hirata" />
      </div>
      <div class="form-row form-group">
        <div>
          <label class="form-label" for="inputBookPublisher">Penerbit *</label>
          <input type="text" id="inputBookPublisher" name="penerbit" class="form-input" required placeholder="Contoh: Bentang Pustaka" />
        </div>
        <div>
          <label class="form-label" for="inputBookYear">Tahun Terbit *</label>
          <input type="number" id="inputBookYear" name="tahun_terbit" class="form-input" required min="1000" max="2099" placeholder="Contoh: 2005" />
        </div>
      </div>
      <div class="form-row form-group">
        <div>
          <label class="form-label" for="inputBookTotalStock">Stok Total *</label>
          <input type="number" id="inputBookTotalStock" name="stok_total" class="form-input" required min="1" value="1" />
        </div>
        <div>
          <label class="form-label" for="inputBookAvailableStock">Stok Tersedia *</label>
          <input type="number" id="inputBookAvailableStock" name="stok_tersedia" class="form-input" required min="0" value="1" />
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="inputBookCategory">Kategori *</label>
        <select id="inputBookCategory" name="kategori" class="form-input" required>
          <option value="" disabled selected>-- Pilih Kategori --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <div class="label-row">
          <label class="form-label" for="selectBookGenre">Genre * <span class="label-optional">(Maks. 5)</span></label>
          <span id="genreCounter" class="label-counter">0/5 dipilih</span>
        </div>
        <select id="selectBookGenre" class="form-input">
          <option value="" disabled selected>-- Pilih Genre (Maksimal 5) --</option>
          <option value="Fantasi">Fantasi</option>
          <option value="Fiksi Ilmiah">Fiksi Ilmiah</option>
          <option value="Misteri">Misteri</option>
          <option value="Thriller">Thriller</option>
          <option value="Horor">Horor</option>
          <option value="Romansa">Romansa</option>
          <option value="Petualangan">Petualangan</option>
          <option value="Sejarah">Sejarah</option>
          <option value="Drama">Drama</option>
          <option value="Komedi">Komedi</option>
          <option value="Teknologi">Teknologi</option>
          <option value="Sains">Sains</option>
          <option value="Bisnis & Ekonomi">Bisnis & Ekonomi</option>
          <option value="Psikologi">Psikologi</option>
          <option value="Pengembangan Diri">Pengembangan Diri</option>
          <option value="Filsafat">Filsafat</option>
        </select>
        <input type="hidden" name="genre" id="hiddenBookGenres" />
        <div id="selectedGenresContainer" class="selected-genres"></div>
      </div>
      <div class="form-group">
        <label class="form-label" for="inputBookSynopsis">Sinopsis Buku <span class="label-optional">(Opsional)</span></label>
        <textarea id="inputBookSynopsis" name="sinopsis" class="form-input form-textarea" rows="3" placeholder="Tuliskan ringkasan singkat isi buku..."></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" id="cancelModalBtn" class="btn-cancel">Batal</button>
        <button type="submit" class="btn-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- ==================== MODAL 2: UPDATE BUKU ==================== -->
<div id="editBookModal" class="modal-overlay hidden">
  <div class="modal-box modal-half">
    <div class="modal-header">
      <h3 class="modal-title">Update Data Buku</h3>
      <button type="button" id="closeEditModalBtn" class="modal-close">&times;</button>
    </div>
    <form id="editBookForm" action="aksi/update_buku.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" id="editBookId" />

      <div class="book-detail-layout">
        <div>
          <div id="editCoverPreviewBox" class="detail-cover">
            <span class="cover-placeholder-text">Cover</span>
            <span class="cover-placeholder-num">1</span>
          </div>
          <div style="margin-top: 12px;">
            <label class="form-label" for="editBookCover">Ganti Cover <span class="label-optional">(Opsional)</span></label>
            <input type="file" id="editBookCover" name="cover" class="form-input form-file" accept="image/jpeg,image/png" />
            <p id="editCurrentCoverInfo" class="form-hint"></p>
          </div>
        </div>

        <div class="detail-info-col">
          <div class="form-group">
            <label class="form-label" for="editBookCategory">Kategori *</label>
            <select id="editBookCategory" name="kategori" class="form-input" required>
              <option value="" disabled>-- Pilih Kategori --</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="editBookTitle">Nama Buku *</label>
            <input type="text" id="editBookTitle" name="judul" class="form-input" required />
          </div>

          <div class="form-row-3 form-group">
            <div>
              <label class="form-label" for="editBookAuthor">Pengarang *</label>
              <input type="text" id="editBookAuthor" name="pengarang" class="form-input" required />
            </div>
            <div>
              <label class="form-label" for="editBookPublisher">Penerbit *</label>
              <input type="text" id="editBookPublisher" name="penerbit" class="form-input" required />
            </div>
            <div>
              <label class="form-label" for="editBookYear">Tahun Terbit *</label>
              <input type="number" id="editBookYear" name="tahun_terbit" class="form-input" required min="1000" max="2099" />
            </div>
          </div>

          <div class="form-row form-group">
            <div>
              <label class="form-label" for="editBookTotalStock">Stok Total *</label>
              <input type="number" id="editBookTotalStock" name="stok_total" class="form-input" required min="1" />
            </div>
            <div>
              <label class="form-label" for="editBookAvailableStock">Stok Tersedia *</label>
              <input type="number" id="editBookAvailableStock" name="stok_tersedia" class="form-input" required min="0" />
            </div>
          </div>

          <div class="form-group">
            <div class="label-row">
              <label class="form-label" for="selectEditGenre">Genre * <span class="label-optional">(Maks. 5)</span></label>
              <span id="editGenreCounter" class="label-counter">0/5 dipilih</span>
            </div>
            <select id="selectEditGenre" class="form-input">
              <option value="" disabled selected>-- Pilih Genre (Maksimal 5) --</option>
              <option value="Fantasi">Fantasi</option>
              <option value="Fiksi Ilmiah">Fiksi Ilmiah</option>
              <option value="Misteri">Misteri</option>
              <option value="Thriller">Thriller</option>
              <option value="Horor">Horor</option>
              <option value="Romansa">Romansa</option>
              <option value="Petualangan">Petualangan</option>
              <option value="Sejarah">Sejarah</option>
              <option value="Drama">Drama</option>
              <option value="Komedi">Komedi</option>
              <option value="Teknologi">Teknologi</option>
              <option value="Sains">Sains</option>
              <option value="Bisnis & Ekonomi">Bisnis & Ekonomi</option>
              <option value="Psikologi">Psikologi</option>
              <option value="Pengembangan Diri">Pengembangan Diri</option>
              <option value="Filsafat">Filsafat</option>
            </select>
            <input type="hidden" name="genre" id="hiddenEditGenres" />
            <div id="selectedEditGenresContainer" class="selected-genres"></div>
          </div>

          <div class="form-group no-margin-bottom">
            <label class="form-label" for="editBookSynopsis">Sinopsis Buku <span class="label-optional">(Opsional)</span></label>
            <textarea id="editBookSynopsis" name="sinopsis" class="form-input form-textarea" rows="3"></textarea>
          </div>
        </div>
      </div>

      <div class="modal-actions detail-actions">
        <button type="button" id="cancelEditModalBtn" class="btn-cancel">Batal</button>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script src="script.js?v=<?= time() ?>"></script>
</body>
</html>
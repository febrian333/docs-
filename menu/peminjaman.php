<?php
require_once '../storage.php';

$books   = getBooks();
$members = getMembers();
$loans   = getLoans();

$booksMap = [];
foreach ($books as $index => $b) {
    $b['card_number'] = $index + 1;
    $booksMap[(int) $b['id']] = $b;
}

$membersMap = [];
foreach ($members as $m) {
    $membersMap[(int) $m['id']] = $m;
}

$counts = [
    'all'          => count($loans),
    'Dipinjam'     => 0,
    'Terlambat'    => 0,
    'Dikembalikan' => 0,
];

foreach ($loans as $l) {
    $st = $l['status'] ?? 'Dipinjam';
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}

$status = $_GET['status'] ?? '';
$statusMessages = [
    'added'       => 'Transaksi peminjaman baru berhasil dicatat dan stok tersedia berkurang.',
    'returned'    => 'Buku berhasil dikembalikan dan stok tersedia bertambah.',
    'extended'    => 'Masa peminjaman berhasil diperpanjang 7 hari.',
    'deleted'     => 'Data peminjaman berhasil dihapus.',
    'unavailable' => 'Gagal: stok tersedia untuk buku tersebut sudah habis.',
    'invalid'     => 'Gagal menyimpan: pastikan semua data peminjaman valid.'
];

$today = date('Y-m-d');
$defaultDue = date('Y-m-d', strtotime('+7 days'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Peminjaman - Perpustakaan</title>
  <link rel="stylesheet" href="../style.css?v=<?= time() ?>" />
</head>
<body>

<div class="app-layout">
  <!-- ==================== 1. SIDEBAR KIRI ==================== -->
  <aside class="sidebar">
    <div class="sidebar-top">
      <a href="../index.php" class="brand-logo" title="Kembali ke Katalog Buku">
        <span class="brand-badge">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
        </span>
        <span class="brand-name">Perpustakaan</span>
      </a>

      <nav class="sidebar-nav">
        <a href="peminjaman.php" class="nav-item active">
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

        <a href="anggota.php" class="nav-item">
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
        <input type="text" id="loanSearchInput" class="search-input" placeholder="Cari nama anggota atau judul buku..." />
      </div>

      <div class="topbar-actions">
        <button id="openLoanModalBtn" type="button" class="btn-add-book">+ Tambah Peminjaman</button>
      </div>
    </header>

    <!-- CONTENT -->
    <main class="catalog-area">
      <?php if (isset($statusMessages[$status])): ?>
        <?php $isError = in_array($status, ['invalid', 'unavailable'], true); ?>
        <div class="alert-banner <?= $isError ? 'alert-error' : 'alert-success' ?>">
          <span><?= htmlspecialchars($statusMessages[$status], ENT_QUOTES, 'UTF-8') ?></span>
          <a href="peminjaman.php" class="alert-close" title="Tutup">&times;</a>
        </div>
      <?php endif; ?>

      <section class="white-panel">
        <div class="panel-header">
          <h1 class="panel-title">Daftar Peminjaman Buku</h1>
          <span class="btn-see-all">Denda Rp 1.000 / Hari</span>
        </div>

        <div class="category-pills" id="loanFilterTabs">
          <button type="button" class="cat-pill active" data-filter="all">Semua (<?= $counts['all'] ?>)</button>
          <button type="button" class="cat-pill" data-filter="Dipinjam">Dipinjam (<?= $counts['Dipinjam'] ?>)</button>
          <button type="button" class="cat-pill" data-filter="Terlambat">Terlambat (<?= $counts['Terlambat'] ?>)</button>
          <button type="button" class="cat-pill" data-filter="Dikembalikan">Dikembalikan (<?= $counts['Dikembalikan'] ?>)</button>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th>Anggota</th>
                <th>Buku</th>
                <th>Tgl Pinjam</th>
                <th>Jatuh Tempo</th>
                <th>Denda</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="loanTableBody">
              <?php if (count($loans) === 0): ?>
                <tr>
                  <td colspan="7" class="text-center text-muted empty-table-cell">
                    Belum ada data peminjaman. Klik tombol <strong>+ Tambah Peminjaman</strong> untuk mencatat transaksi.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($loans as $index => $loan): ?>
                  <?php
                    $member = $membersMap[(int) $loan['member_id']] ?? null;
                    $book   = $booksMap[(int) $loan['book_id']] ?? null;

                    $memberLabel = $member
                        ? $member['kode'] . ' - ' . $member['nama']
                        : 'Anggota #' . $loan['member_id'];
                    $bookTitle = $book ? $book['judul'] : 'Buku #' . $loan['book_id'];

                    $loanStatus = $loan['status'] ?? 'Dipinjam';
                    $displayFine = ($loanStatus === 'Dikembalikan')
                        ? (int) ($loan['denda'] ?? 0)
                        : calculateFine($loan['jatuh_tempo'], $today);

                    $badgeClass = 'badge-borrowed';
                    if ($loanStatus === 'Terlambat') $badgeClass = 'badge-overdue';
                    if ($loanStatus === 'Dikembalikan') $badgeClass = 'badge-returned';

                    $hasCoverFile = !empty($book['cover']) && file_exists(dirname(__DIR__) . '/' . $book['cover']);

                    $detailPayload = [
                        'id'              => (int) $loan['id'],
                        'member_label'    => $memberLabel,
                        'member_kontak'   => $member['kontak'] ?? '-',
                        'book_title'      => $bookTitle,
                        'book_author'     => $book['pengarang'] ?? '-',
                        'book_category'   => $book['kategori'] ?? '-',
                        'book_cover'      => $hasCoverFile ? '../' . $book['cover'] : '',
                        'book_number'     => $book['card_number'] ?? 1,
                        'tanggal_pinjam'  => $loan['tanggal_pinjam'],
                        'jatuh_tempo'     => $loan['jatuh_tempo'],
                        'tanggal_kembali' => $loan['tanggal_kembali'] ?? '-',
                        'denda'           => $displayFine,
                        'status'          => $loanStatus,
                    ];
                    $jsonAttr = htmlspecialchars(json_encode($detailPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $searchText = htmlspecialchars(mb_strtolower($memberLabel . ' ' . $bookTitle), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr class="loan-row" data-loan="<?= $jsonAttr ?>" data-status="<?= htmlspecialchars($loanStatus, ENT_QUOTES, 'UTF-8') ?>" data-search="<?= $searchText ?>" title="Klik untuk melihat detail peminjaman">
                    <td><?= $index + 1 ?></td>
                    <td class="font-medium"><?= htmlspecialchars($memberLabel, ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($bookTitle, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="nowrap"><?= htmlspecialchars($loan['tanggal_pinjam'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="nowrap"><?= htmlspecialchars($loan['jatuh_tempo'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="nowrap <?= $displayFine > 0 ? 'text-fine' : 'text-muted' ?>">
                      <?= $displayFine > 0 ? 'Rp ' . number_format($displayFine, 0, ',', '.') : '-' ?>
                    </td>
                    <td class="nowrap">
                      <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($loanStatus, ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
</div>

<!-- ==================== MODAL 1: TAMBAH PEMINJAMAN ==================== -->
<div id="loanModal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title">Tambah Peminjaman</h3>
      <button type="button" id="closeLoanModalBtn" class="modal-close">&times;</button>
    </div>
    <form id="addLoanForm" action="../aksi/tambah_peminjaman.php" method="POST">
      <div class="form-group">
        <label class="form-label" for="selectLoanMember">Anggota Peminjam *</label>
        <select id="selectLoanMember" name="member_id" class="form-input" required>
          <?php if (count($members) === 0): ?>
            <option value="" disabled selected>Belum ada data anggota</option>
          <?php else: ?>
            <option value="" disabled selected>-- Pilih Anggota --</option>
            <?php foreach ($members as $m): ?>
              <option value="<?= (int) $m['id'] ?>">
                <?= htmlspecialchars($m['kode'] . ' - ' . $m['nama'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" for="selectLoanBook">Pilih Buku *</label>
        <select id="selectLoanBook" name="book_id" class="form-input" required>
          <?php if (count($books) === 0): ?>
            <option value="" disabled selected>Belum ada buku di katalog</option>
          <?php else: ?>
            <option value="" disabled selected>-- Pilih Buku yang Tersedia --</option>
            <?php foreach ($books as $idx => $b): ?>
              <?php
                $stokTotal    = (int) ($b['stok_total'] ?? 1);
                $stokTersedia = (int) ($b['stok_tersedia'] ?? $stokTotal);
                $isOutOfStock = $stokTersedia <= 0;
                $stockLabel   = $isOutOfStock
                    ? "Stok Habis: 0/{$stokTotal}"
                    : "Tersedia: {$stokTersedia}/{$stokTotal}";
              ?>
              <option value="<?= (int) $b['id'] ?>" <?= $isOutOfStock ? 'disabled' : '' ?>>
                #<?= $idx + 1 ?> - <?= htmlspecialchars($b['judul'], ENT_QUOTES, 'UTF-8') ?> (<?= $stockLabel ?>)
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>
        <p class="form-hint">Buku otomatis dinonaktifkan apabila stok tersedia mencapai 0.</p>
      </div>

      <div class="form-row form-group">
        <div>
          <label class="form-label" for="inputLoanDate">Tanggal Pinjam *</label>
          <input type="date" id="inputLoanDate" name="tanggal_pinjam" class="form-input" value="<?= $today ?>" required />
        </div>
        <div>
          <label class="form-label" for="inputDueDate">Jatuh Tempo *</label>
          <input type="date" id="inputDueDate" name="jatuh_tempo" class="form-input" value="<?= $defaultDue ?>" required />
        </div>
      </div>
      <p class="form-hint form-group">Durasi standar peminjaman adalah 7 hari (denda keterlambatan Rp 1.000/hari).</p>

      <div class="modal-actions">
        <button type="button" id="cancelLoanModalBtn" class="btn-cancel">Batal</button>
        <button type="submit" class="btn-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- ==================== MODAL 2: DETAIL PEMINJAMAN ==================== -->
<div id="loanDetailModal" class="modal-overlay hidden">
  <div class="modal-box modal-half">
    <div class="modal-header">
      <h3 class="modal-title">Detail Transaksi Peminjaman</h3>
      <button type="button" id="closeLoanDetailBtn" class="modal-close">&times;</button>
    </div>

    <div id="loanDetailContent" class="book-detail-layout"></div>

    <div class="modal-actions detail-actions detail-actions-between">
      <div class="detail-crud-group">
        <form id="returnLoanForm" action="../aksi/kembalikan_buku.php" method="POST" class="inline-form">
          <input type="hidden" name="id" id="returnLoanId" />
          <button type="submit" id="btnReturnLoan" class="btn-submit">Kembalikan Buku</button>
        </form>

        <form id="extendLoanForm" action="../aksi/perpanjang_peminjaman.php" method="POST" class="inline-form">
          <input type="hidden" name="id" id="extendLoanId" />
          <button type="submit" id="btnExtendLoan" class="btn-update">Perpanjang (+7 Hari)</button>
        </form>

        <form id="deleteLoanForm" action="../aksi/hapus_peminjaman.php" method="POST" class="inline-form">
          <input type="hidden" name="id" id="deleteLoanId" />
          <button type="submit" class="btn-danger">Hapus</button>
        </form>
      </div>
      <button type="button" id="closeLoanDetailFooterBtn" class="btn-cancel">Tutup</button>
    </div>
  </div>
</div>

<script src="../script.js?v=<?= time() ?>"></script>
</body>
</html>
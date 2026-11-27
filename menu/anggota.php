<?php
require_once '../storage.php';

$members = getMembers();
$loans   = getLoans();
$books   = getBooks();

$booksMap = [];
foreach ($books as $b) {
    $booksMap[(int) $b['id']] = $b;
}

$memberStats = [];
foreach ($members as $m) {
    $memberStats[(int) $m['id']] = [
        'active_count'  => 0,
        'overdue_count' => 0,
        'total_history' => 0,
        'active_books'  => []
    ];
}

foreach ($loans as $loan) {
    $mId = (int) ($loan['member_id'] ?? 0);
    if (!isset($memberStats[$mId])) {
        continue;
    }

    $memberStats[$mId]['total_history']++;
    $st = $loan['status'] ?? 'Dipinjam';

    if ($st !== 'Dikembalikan') {
        $memberStats[$mId]['active_count']++;
        if ($st === 'Terlambat') {
            $memberStats[$mId]['overdue_count']++;
        }

        $bId = (int) ($loan['book_id'] ?? 0);
        $bookTitle = $booksMap[$bId]['judul'] ?? ('Buku #' . $bId);
        $memberStats[$mId]['active_books'][] = [
            'judul'       => $bookTitle,
            'jatuh_tempo' => $loan['jatuh_tempo'] ?? '-',
            'status'      => $st
        ];
    }
}

$counts = [
    'all'       => count($members),
    'borrowing' => 0,
    'free'      => 0
];

foreach ($memberStats as $st) {
    if ($st['active_count'] > 0) {
        $counts['borrowing']++;
    } else {
        $counts['free']++;
    }
}

$suggestedCode = generateNextMemberCode($members);

$status = $_GET['status'] ?? '';
$statusMessages = [
    'added'              => 'Anggota baru berhasil ditambahkan.',
    'updated'            => 'Data anggota berhasil diperbarui.',
    'deleted'            => 'Data anggota berhasil dihapus.',
    'active_loan_delete' => 'Gagal menghapus: anggota ini masih memiliki buku yang sedang dipinjam.',
    'invalid'            => 'Gagal menyimpan: pastikan nama dan kontak sudah terisi.'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Anggota - Perpustakaan</title>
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
        <a href="peminjaman.php" class="nav-item">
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

        <a href="anggota.php" class="nav-item active">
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
        <input type="text" id="memberSearchInput" class="search-input" placeholder="Cari kode, nama, atau kontak anggota..." />
      </div>

      <div class="topbar-actions">
        <button id="openMemberModalBtn" type="button" class="btn-add-book">+ Tambah Anggota</button>
      </div>
    </header>

    <!-- CONTENT -->
    <main class="catalog-area">
      <?php if (isset($statusMessages[$status])): ?>
        <?php $isError = in_array($status, ['invalid', 'active_loan_delete'], true); ?>
        <div class="alert-banner <?= $isError ? 'alert-error' : 'alert-success' ?>">
          <span><?= htmlspecialchars($statusMessages[$status], ENT_QUOTES, 'UTF-8') ?></span>
          <a href="anggota.php" class="alert-close" title="Tutup">&times;</a>
        </div>
      <?php endif; ?>

      <section class="white-panel">
        <div class="panel-header">
          <h1 class="panel-title">Daftar Anggota Perpustakaan</h1>
          <span class="btn-see-all">Total <?= $counts['all'] ?> Anggota</span>
        </div>

        <div class="category-pills" id="memberFilterTabs">
          <button type="button" class="cat-pill active" data-filter="all">Semua (<?= $counts['all'] ?>)</button>
          <button type="button" class="cat-pill" data-filter="borrowing">Sedang Meminjam (<?= $counts['borrowing'] ?>)</button>
          <button type="button" class="cat-pill" data-filter="free">Bebas Pinjaman (<?= $counts['free'] ?>)</button>
        </div>

        <div class="table-wrapper">
          <table class="data-table">
            <thead>
              <tr>
                <th class="col-no">No</th>
                <th>Kode Anggota</th>
                <th>Nama Lengkap</th>
                <th>Kontak</th>
                <th class="text-center">Pinjaman Aktif</th>
                <th class="text-center">Total Pinjam</th>
              </tr>
            </thead>
            <tbody id="memberTableBody">
              <?php if (count($members) === 0): ?>
                <tr>
                  <td colspan="6" class="text-center text-muted empty-table-cell">
                    Belum ada data anggota. Klik tombol <strong>+ Tambah Anggota</strong> untuk mendaftarkan anggota baru.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($members as $index => $member): ?>
                  <?php
                    $mId   = (int) $member['id'];
                    $stats = $memberStats[$mId] ?? ['active_count' => 0, 'overdue_count' => 0, 'total_history' => 0, 'active_books' => []];
                    $filterGroup = $stats['active_count'] > 0 ? 'borrowing' : 'free';

                    $detailPayload = [
                        'id'            => $mId,
                        'kode'          => $member['kode'],
                        'nama'          => $member['nama'],
                        'kontak'        => $member['kontak'],
                        'alamat'        => $member['alamat'] ?? '',
                        'active_count'  => $stats['active_count'],
                        'overdue_count' => $stats['overdue_count'],
                        'total_history' => $stats['total_history'],
                        'active_books'  => $stats['active_books']
                    ];
                    $jsonAttr = htmlspecialchars(json_encode($detailPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $searchText = htmlspecialchars(mb_strtolower($member['kode'] . ' ' . $member['nama'] . ' ' . $member['kontak']), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr class="loan-row member-row" data-member="<?= $jsonAttr ?>" data-filter-group="<?= $filterGroup ?>" data-search="<?= $searchText ?>" title="Klik untuk melihat detail anggota">
                    <td><?= $index + 1 ?></td>
                    <td class="font-mono font-semibold nowrap"><?= htmlspecialchars($member['kode'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="font-medium"><?= htmlspecialchars($member['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="nowrap"><?= htmlspecialchars($member['kontak'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-center nowrap">
                      <?php if ($stats['overdue_count'] > 0): ?>
                        <span class="badge badge-overdue"><?= $stats['active_count'] ?> Buku (<?= $stats['overdue_count'] ?> Terlambat)</span>
                      <?php elseif ($stats['active_count'] > 0): ?>
                        <span class="badge badge-borrowed"><?= $stats['active_count'] ?> Buku</span>
                      <?php else: ?>
                        <span class="badge badge-returned">0 Buku</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center nowrap font-semibold"><?= $stats['total_history'] ?>x</td>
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

<!-- ==================== MODAL 1: TAMBAH ANGGOTA ==================== -->
<div id="memberModal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title">Tambah Anggota Baru</h3>
      <button type="button" id="closeMemberModalBtn" class="modal-close">&times;</button>
    </div>
    <form id="addMemberForm" action="../aksi/tambah_anggota.php" method="POST">
      <div class="form-group">
        <label class="form-label" for="inputMemberCode">Kode Anggota <span class="label-optional">(Otomatis)</span></label>
        <input type="text" id="inputMemberCode" class="form-input font-mono" value="<?= htmlspecialchars($suggestedCode, ENT_QUOTES, 'UTF-8') ?>" readonly />
        <p class="form-hint">Kode anggota dibuat otomatis oleh sistem dan tidak dapat diubah.</p>
      </div>
      <div class="form-group">
        <label class="form-label" for="inputMemberName">Nama Lengkap *</label>
        <input type="text" id="inputMemberName" name="nama" class="form-input" required placeholder="Contoh: Dewi Lestari" />
      </div>
      <div class="form-group">
        <label class="form-label" for="inputMemberContact">Kontak (No. HP / Email) *</label>
        <input type="text" id="inputMemberContact" name="kontak" class="form-input" required placeholder="Contoh: 0812-3456-7890" />
      </div>
      <div class="form-group">
        <label class="form-label" for="inputMemberAddress">Alamat <span class="label-optional">(Opsional)</span></label>
        <textarea id="inputMemberAddress" name="alamat" class="form-input form-textarea" rows="3" placeholder="Tuliskan alamat lengkap anggota..."></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" id="cancelMemberModalBtn" class="btn-cancel">Batal</button>
        <button type="submit" class="btn-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- ==================== MODAL 2: DETAIL ANGGOTA ==================== -->
<div id="memberDetailModal" class="modal-overlay hidden">
  <div class="modal-box modal-half">
    <div class="modal-header">
      <h3 class="modal-title">Informasi Detail Anggota</h3>
      <button type="button" id="closeMemberDetailBtn" class="modal-close">&times;</button>
    </div>

    <div id="memberDetailContent" class="detail-info-col"></div>

    <div class="modal-actions detail-actions detail-actions-between">
      <div class="detail-crud-group">
        <button type="button" id="openEditMemberBtn" class="btn-update">Update</button>
        <form id="deleteMemberForm" action="../aksi/hapus_anggota.php" method="POST" class="inline-form">
          <input type="hidden" name="id" id="deleteMemberId" />
          <button type="submit" class="btn-danger">Delete</button>
        </form>
      </div>
      <button type="button" id="closeMemberDetailFooterBtn" class="btn-cancel">Tutup</button>
    </div>
  </div>
</div>

<!-- ==================== MODAL 3: UPDATE ANGGOTA ==================== -->
<div id="editMemberModal" class="modal-overlay hidden">
  <div class="modal-box">
    <div class="modal-header">
      <h3 class="modal-title">Update Data Anggota</h3>
      <button type="button" id="closeEditMemberBtn" class="modal-close">&times;</button>
    </div>
    <form id="editMemberForm" action="../aksi/update_anggota.php" method="POST">
      <input type="hidden" name="id" id="editMemberId" />

      <div class="form-group">
        <label class="form-label" for="editMemberCode">Kode Anggota <span class="label-optional">(Otomatis)</span></label>
        <input type="text" id="editMemberCode" class="form-input font-mono" readonly />
        <p class="form-hint">Kode anggota bersifat permanen dan tidak dapat diubah.</p>
      </div>
      <div class="form-group">
        <label class="form-label" for="editMemberName">Nama Lengkap *</label>
        <input type="text" id="editMemberName" name="nama" class="form-input" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="editMemberContact">Kontak (No. HP / Email) *</label>
        <input type="text" id="editMemberContact" name="kontak" class="form-input" required />
      </div>
      <div class="form-group">
        <label class="form-label" for="editMemberAddress">Alamat <span class="label-optional">(Opsional)</span></label>
        <textarea id="editMemberAddress" name="alamat" class="form-input form-textarea" rows="3"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" id="cancelEditMemberBtn" class="btn-cancel">Batal</button>
        <button type="submit" class="btn-submit">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script src="../script.js?v=<?= time() ?>"></script>
</body>
</html>
<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/peminjaman.php');
    exit;
}

$memberId      = (int) ($_POST['member_id'] ?? 0);
$bookId        = (int) ($_POST['book_id'] ?? 0);
$tanggalPinjam = trim($_POST['tanggal_pinjam'] ?? '');
$jatuhTempo    = trim($_POST['jatuh_tempo'] ?? '');

if ($memberId <= 0 || $bookId <= 0 || $tanggalPinjam === '' || $jatuhTempo === '' || $jatuhTempo < $tanggalPinjam) {
    header('Location: ../menu/peminjaman.php?status=invalid');
    exit;
}

$books = getBooks();
$members = getMembers();

$selectedBook = null;
foreach ($books as $b) {
    if ((int) $b['id'] === $bookId) {
        $selectedBook = $b;
        break;
    }
}

$memberExists = in_array($memberId, array_map('intval', array_column($members, 'id')), true);

if (!$selectedBook || !$memberExists) {
    header('Location: ../menu/peminjaman.php?status=invalid');
    exit;
}

// Cek ketersediaan stok buku
if ((int) ($selectedBook['stok_tersedia'] ?? 0) <= 0) {
    header('Location: ../menu/peminjaman.php?status=unavailable');
    exit;
}

$loans = getLoans();
$nextId = empty($loans) ? 1 : max(array_column($loans, 'id')) + 1;
$today = date('Y-m-d');

$newLoan = [
    'id'              => $nextId,
    'member_id'       => $memberId,
    'book_id'         => $bookId,
    'tanggal_pinjam'  => $tanggalPinjam,
    'jatuh_tempo'     => $jatuhTempo,
    'tanggal_kembali' => null,
    'denda'           => 0,
    'status'          => ($jatuhTempo < $today) ? 'Terlambat' : 'Dipinjam'
];

array_unshift($loans, $newLoan);

if (saveLoans($loans)) {
    adjustBookStock($bookId, -1);
}

header('Location: ../menu/peminjaman.php?status=added');
exit;
<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$judul        = trim($_POST['judul'] ?? '');
$pengarang    = trim($_POST['pengarang'] ?? '');
$penerbit     = trim($_POST['penerbit'] ?? '');
$tahun_terbit = (int) ($_POST['tahun_terbit'] ?? 0);
$stokTotal    = (int) ($_POST['stok_total'] ?? 0);
$stokTersedia = isset($_POST['stok_tersedia']) && $_POST['stok_tersedia'] !== ''
    ? (int) $_POST['stok_tersedia']
    : $stokTotal;
$kategori     = trim($_POST['kategori'] ?? '');
$genreRaw     = trim($_POST['genre'] ?? '');
$sinopsis     = trim($_POST['sinopsis'] ?? '');

$genres = array_values(array_filter(array_map('trim', explode(',', $genreRaw))));
$genres = array_slice($genres, 0, 5);

if ($judul === '' || $pengarang === '' || $penerbit === '' || $tahun_terbit <= 0 || $kategori === '' || count($genres) === 0) {
    header('Location: ../index.php?status=invalid');
    exit;
}

if ($stokTotal < 1 || $stokTersedia < 0 || $stokTersedia > $stokTotal) {
    header('Location: ../index.php?status=invalid_stock');
    exit;
}

$books = getBooks();
$nextId = empty($books) ? 1 : max(array_column($books, 'id')) + 1;
$coverPath = handleCoverUpload('cover');

$books[] = [
    'id'            => $nextId,
    'cover'         => $coverPath,
    'judul'         => $judul,
    'pengarang'     => $pengarang,
    'penerbit'      => $penerbit,
    'tahun_terbit'  => $tahun_terbit,
    'stok_total'    => $stokTotal,
    'stok_tersedia' => $stokTersedia,
    'kategori'      => $kategori,
    'genres'        => $genres,
    'sinopsis'      => $sinopsis
];

saveBooks($books);

header('Location: ../index.php?status=added');
exit;
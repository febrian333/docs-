<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$id           = (int) ($_POST['id'] ?? 0);
$judul        = trim($_POST['judul'] ?? '');
$pengarang    = trim($_POST['pengarang'] ?? '');
$penerbit     = trim($_POST['penerbit'] ?? '');
$tahun_terbit = (int) ($_POST['tahun_terbit'] ?? 0);
$stokTotal    = (int) ($_POST['stok_total'] ?? 0);
$stokTersedia = (int) ($_POST['stok_tersedia'] ?? 0);
$kategori     = trim($_POST['kategori'] ?? '');
$genreRaw     = trim($_POST['genre'] ?? '');
$sinopsis     = trim($_POST['sinopsis'] ?? '');

$genres = array_values(array_filter(array_map('trim', explode(',', $genreRaw))));
$genres = array_slice($genres, 0, 5);

if ($id <= 0 || $judul === '' || $pengarang === '' || $penerbit === '' || $tahun_terbit <= 0 || $kategori === '' || count($genres) === 0) {
    header('Location: ../index.php?status=invalid');
    exit;
}

$activeLoans = countActiveLoansForBook($id);
if ($stokTotal < 1 || $stokTersedia < 0 || $stokTersedia > $stokTotal || $stokTotal < $activeLoans) {
    header('Location: ../index.php?status=invalid_stock');
    exit;
}

$books = getBooks();
$updated = false;

foreach ($books as &$book) {
    if ((int) $book['id'] === $id) {
        $oldCover = $book['cover'] ?? '';
        $book['cover']         = handleCoverUpload('cover', $oldCover);
        $book['judul']         = $judul;
        $book['pengarang']     = $pengarang;
        $book['penerbit']      = $penerbit;
        $book['tahun_terbit']  = $tahun_terbit;
        $book['stok_total']    = $stokTotal;
        $book['stok_tersedia'] = $stokTersedia;
        $book['kategori']      = $kategori;
        $book['genres']        = $genres;
        $book['sinopsis']      = $sinopsis;
        $updated = true;
        break;
    }
}
unset($book);

if ($updated) {
    saveBooks($books);
    header('Location: ../index.php?status=updated');
    exit;
}

header('Location: ../index.php');
exit;
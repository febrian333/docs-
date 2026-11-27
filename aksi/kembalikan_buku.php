<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/peminjaman.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    $loans = getLoans();
    $today = date('Y-m-d');
    $returnedBookId = 0;

    foreach ($loans as &$loan) {
        if ((int) $loan['id'] === $id && ($loan['status'] ?? '') !== 'Dikembalikan') {
            $loan['tanggal_kembali'] = $today;
            $loan['denda']           = calculateFine($loan['jatuh_tempo'], $today);
            $loan['status']          = 'Dikembalikan';
            $returnedBookId          = (int) $loan['book_id'];
            break;
        }
    }
    unset($loan);

    if ($returnedBookId > 0 && saveLoans($loans)) {
        adjustBookStock($returnedBookId, 1);
        header('Location: ../menu/peminjaman.php?status=returned');
        exit;
    }
}

header('Location: ../menu/peminjaman.php');
exit;
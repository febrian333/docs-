<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/peminjaman.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    $loans = getLoans();
    $remaining = [];
    $restoreBookId = 0;

    foreach ($loans as $loan) {
        if ((int) $loan['id'] === $id) {
            if (($loan['status'] ?? '') !== 'Dikembalikan') {
                $restoreBookId = (int) $loan['book_id'];
            }
            continue;
        }
        $remaining[] = $loan;
    }

    if (saveLoans($remaining) && $restoreBookId > 0) {
        adjustBookStock($restoreBookId, 1);
    }
}

header('Location: ../menu/peminjaman.php?status=deleted');
exit;
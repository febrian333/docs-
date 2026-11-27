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
    $updated = false;

    foreach ($loans as &$loan) {
        if ((int) $loan['id'] === $id && ($loan['status'] ?? '') !== 'Dikembalikan') {
            $baseDate = ($loan['jatuh_tempo'] < $today) ? $today : $loan['jatuh_tempo'];
            $newDueDate = date('Y-m-d', strtotime($baseDate . ' +7 days'));

            $loan['jatuh_tempo'] = $newDueDate;
            $loan['status']      = ($newDueDate < $today) ? 'Terlambat' : 'Dipinjam';
            $updated = true;
            break;
        }
    }
    unset($loan);

    if ($updated) {
        saveLoans($loans);
        header('Location: ../menu/peminjaman.php?status=extended');
        exit;
    }
}

header('Location: ../menu/peminjaman.php');
exit;
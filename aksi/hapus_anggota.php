<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/anggota.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    // Cegah penghapusan jika anggota masih memiliki pinjaman aktif
    if (countActiveLoansForMember($id) > 0) {
        header('Location: ../menu/anggota.php?status=active_loan_delete');
        exit;
    }

    $members = getMembers();
    $remaining = array_filter($members, fn($m) => (int) $m['id'] !== $id);
    saveMembers($remaining);
}

header('Location: ../menu/anggota.php?status=deleted');
exit;
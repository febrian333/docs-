<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/anggota.php');
    exit;
}

$id     = (int) ($_POST['id'] ?? 0);
$nama   = trim($_POST['nama'] ?? '');
$kontak = trim($_POST['kontak'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

if ($id <= 0 || $nama === '' || $kontak === '') {
    header('Location: ../menu/anggota.php?status=invalid');
    exit;
}

$members = getMembers();
$updated = false;

foreach ($members as &$member) {
    if ((int) $member['id'] === $id) {
        // Kode anggota dipertahankan agar tidak dapat diubah
        $member['nama']   = $nama;
        $member['kontak'] = $kontak;
        $member['alamat'] = $alamat;
        $updated = true;
        break;
    }
}
unset($member);

if ($updated) {
    saveMembers($members);
    header('Location: ../menu/anggota.php?status=updated');
    exit;
}

header('Location: ../menu/anggota.php');
exit;
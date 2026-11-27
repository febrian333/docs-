<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../menu/anggota.php');
    exit;
}

$nama   = trim($_POST['nama'] ?? '');
$kontak = trim($_POST['kontak'] ?? '');
$alamat = trim($_POST['alamat'] ?? '');

if ($nama === '' || $kontak === '') {
    header('Location: ../menu/anggota.php?status=invalid');
    exit;
}

$members = getMembers();
$nextId  = empty($members) ? 1 : max(array_column($members, 'id')) + 1;
$kode    = generateNextMemberCode($members);

$members[] = [
    'id'     => $nextId,
    'kode'   => $kode,
    'nama'   => $nama,
    'kontak' => $kontak,
    'alamat' => $alamat
];

saveMembers($members);

header('Location: ../menu/anggota.php?status=added');
exit;
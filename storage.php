<?php
date_default_timezone_set('Asia/Jakarta');

define('DATA_DIR', __DIR__ . '/data');
define('BOOKS_FILE', DATA_DIR . '/books.json');
define('LOANS_FILE', DATA_DIR . '/loans.json');
define('MEMBERS_FILE', DATA_DIR . '/members.json');
define('UPLOAD_DIR', __DIR__ . '/uploads');
define('FINE_PER_DAY', 1000); // Tarif denda Rp 1.000 per hari keterlambatan

function ensureDataDir(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0777, true);
    }
}

// ==================== BUKU & STOK ====================
function getBooks(): array
{
    ensureDataDir();

    if (!file_exists(BOOKS_FILE)) {
        file_put_contents(BOOKS_FILE, json_encode([], JSON_PRETTY_PRINT));
        return [];
    }

    $data = json_decode(file_get_contents(BOOKS_FILE), true);
    if (!is_array($data)) {
        return [];
    }

    foreach ($data as &$book) {
        if (!isset($book['stok_total'])) {
            $book['stok_total'] = 1;
        }
        if (!isset($book['stok_tersedia'])) {
            $book['stok_tersedia'] = (int) $book['stok_total'];
        }
    }
    unset($book);

    return $data;
}

function saveBooks(array $books): bool
{
    ensureDataDir();
    $json = json_encode(array_values($books), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(BOOKS_FILE, $json, LOCK_EX) !== false;
}

function adjustBookStock(int $bookId, int $delta): bool
{
    $books = getBooks();
    $updated = false;

    foreach ($books as &$book) {
        if ((int) $book['id'] === $bookId) {
            $total = max(0, (int) ($book['stok_total'] ?? 1));
            $currentAvailable = (int) ($book['stok_tersedia'] ?? $total);
            $newAvailable = max(0, min($total, $currentAvailable + $delta));

            $book['stok_tersedia'] = $newAvailable;
            $updated = true;
            break;
        }
    }
    unset($book);

    if ($updated) {
        return saveBooks($books);
    }

    return false;
}

function handleCoverUpload(string $inputName, string $oldCover = ''): string
{
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
        return $oldCover;
    }

    $allowedExt = ['jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        return $oldCover;
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }

    $fileName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $relativePath = 'uploads/' . $fileName;
    $targetPath = __DIR__ . '/' . $relativePath;

    if (move_uploaded_file($_FILES[$inputName]['tmp_name'], $targetPath)) {
        if ($oldCover !== '' && file_exists(__DIR__ . '/' . $oldCover)) {
            unlink(__DIR__ . '/' . $oldCover);
        }
        return $relativePath;
    }

    return $oldCover;
}

// ==================== ANGGOTA ====================
function getMembers(): array
{
    ensureDataDir();

    if (!file_exists(MEMBERS_FILE)) {
        $defaultMembers = [
            ['id' => 1, 'kode' => 'AGT-001', 'nama' => 'Budi Santoso', 'kontak' => '0812-3456-7801', 'alamat' => 'Jl. Merdeka No. 10, Bandung'],
            ['id' => 2, 'kode' => 'AGT-002', 'nama' => 'Siti Aminah', 'kontak' => '0812-3456-7802', 'alamat' => 'Jl. Asia Afrika No. 25, Bandung'],
            ['id' => 3, 'kode' => 'AGT-003', 'nama' => 'Rizky Pratama', 'kontak' => '0812-3456-7803', 'alamat' => 'Jl. Antapani No. 14, Bandung']
        ];
        saveMembers($defaultMembers);
        return $defaultMembers;
    }

    $data = json_decode(file_get_contents(MEMBERS_FILE), true);
    if (!is_array($data)) {
        return [];
    }

    foreach ($data as &$member) {
        if (!isset($member['alamat'])) {
            $member['alamat'] = '';
        }
    }
    unset($member);

    return $data;
}

function saveMembers(array $members): bool
{
    ensureDataDir();
    $json = json_encode(array_values($members), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(MEMBERS_FILE, $json, LOCK_EX) !== false;
}

function generateNextMemberCode(array $members): string
{
    $maxNum = 0;
    foreach ($members as $m) {
        if (preg_match('/(\d+)$/', $m['kode'] ?? '', $matches)) {
            $num = (int) $matches[1];
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
    }
    return 'AGT-' . str_pad((string) ($maxNum + 1), 3, '0', STR_PAD_LEFT);
}

// ==================== PEMINJAMAN & DENDA ====================
function calculateFine(string $dueDate, ?string $compareDate = null): int
{
    $endDate = $compareDate ?: date('Y-m-d');
    $dueTs = strtotime($dueDate);
    $endTs = strtotime($endDate);

    if (!$dueTs || !$endTs || $endTs <= $dueTs) {
        return 0;
    }

    $daysLate = (int) floor(($endTs - $dueTs) / 86400);
    return $daysLate * FINE_PER_DAY;
}

function getLoans(): array
{
    ensureDataDir();

    if (!file_exists(LOANS_FILE)) {
        file_put_contents(LOANS_FILE, json_encode([], JSON_PRETTY_PRINT));
        return [];
    }

    $loans = json_decode(file_get_contents(LOANS_FILE), true);
    if (!is_array($loans)) {
        return [];
    }

    $today = date('Y-m-d');
    $hasChanges = false;

    foreach ($loans as &$loan) {
        if (($loan['status'] ?? '') === 'Dipinjam' && ($loan['jatuh_tempo'] ?? '') < $today) {
            $loan['status'] = 'Terlambat';
            $hasChanges = true;
        }
    }
    unset($loan);

    if ($hasChanges) {
        saveLoans($loans);
    }

    return $loans;
}

function saveLoans(array $loans): bool
{
    ensureDataDir();
    $json = json_encode(array_values($loans), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents(LOANS_FILE, $json, LOCK_EX) !== false;
}

function countActiveLoansForBook(int $bookId): int
{
    $loans = getLoans();
    $count = 0;

    foreach ($loans as $loan) {
        if ((int) ($loan['book_id'] ?? 0) === $bookId && ($loan['status'] ?? '') !== 'Dikembalikan') {
            $count++;
        }
    }

    return $count;
}

function countActiveLoansForMember(int $memberId): int
{
    $loans = getLoans();
    $count = 0;

    foreach ($loans as $loan) {
        if ((int) ($loan['member_id'] ?? 0) === $memberId && ($loan['status'] ?? '') !== 'Dikembalikan') {
            $count++;
        }
    }

    return $count;
}
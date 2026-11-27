<?php
require_once '../storage.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);

if ($id > 0) {
    if (countActiveLoansForBook($id) > 0) {
        header('Location: ../index.php?status=borrowed_delete');
        exit;
    }

    $books = getBooks();
    $remainingBooks = [];

    foreach ($books as $book) {
        if ((int) $book['id'] === $id) {
            if (!empty($book['cover']) && file_exists(dirname(__DIR__) . '/' . $book['cover'])) {
                unlink(dirname(__DIR__) . '/' . $book['cover']);
            }
            continue;
        }
        $remainingBooks[] = $book;
    }

    saveBooks($remainingBooks);
}

header('Location: ../index.php?status=deleted');
exit;
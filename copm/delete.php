<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? '';

if ($id !== '') {
    try {
        $stmt = $pdo->prepare("DELETE FROM COPM WHERE id_copm = :id");
        $stmt->execute([':id' => $id]);
        header('Location: index.php?msg=deleted');
        exit;
    } catch (PDOException $e) {
        die("Gagal menghapus data COPM: " . $e->getMessage());
    }
}

header('Location: index.php');
exit;

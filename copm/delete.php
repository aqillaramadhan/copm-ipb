<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once '../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_copm     = trim($_POST['id_copm'] ?? '');
    $is_media    = !empty($_SESSION['is_media']);
    $user_div_id = $_SESSION['user_divisi_id'] ?? '';

    if ($id_copm !== '') {
        $check = $pdo->prepare("SELECT id_divisi, status_copm FROM COPM WHERE id_copm = :id");
        $check->execute([':id' => $id_copm]);
        $row = $check->fetch();

        if ($row) {
            if (!$is_media && (trim($row['id_divisi']) !== $user_div_id || $row['status_copm'] !== 'Masuk')) {
                header('Location: index.php?msg=forbidden');
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM COPM WHERE id_copm = :id");
            $stmt->execute([':id' => $id_copm]);
        }
    }
}

header('Location: index.php?msg=deleted');
exit;
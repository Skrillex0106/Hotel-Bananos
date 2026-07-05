<?php
session_start();
include '../../../config/db.php';

$id = $_GET['id'] ?? null;

if ($id) {
    $sentencia = $pdo->prepare("DELETE FROM habitaciones WHERE id = ?");
    $sentencia->execute([$id]);
}

header("Location: ../../dashboard.php?p=habitaciones&msg=deleted");
exit;
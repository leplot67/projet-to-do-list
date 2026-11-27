<?php
require __DIR__ . '/auth.php';

if (!isset($_SESSION['user_id'])) {
    set_flash_message('Vous êtes déjà déconnecté.');
    header('Location: accueil.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    set_flash_message('La demande de déconnexion est invalide.', 'error');
    header('Location: accueil.php');
    exit;
}

$_SESSION = [];
session_regenerate_id(true);
set_flash_message('Vous êtes déconnecté.', 'success');

header('Location: accueil.php', true, 303);
exit;
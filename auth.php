<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function set_flash_message(string $message, string $type = 'info'): void
{
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type,
    ];
}

function take_flash_message(): ?array
{
    if (!isset($_SESSION['flash_message']) || !is_array($_SESSION['flash_message'])) {
        return null;
    }

    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);

    return $message;
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function is_valid_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_guest(): void
{
    if (isset($_SESSION['user_id'])) {
        set_flash_message('Vous êtes déjà connecté.');
        header('Location: accueil.php');
        exit;
    }
}

function require_authentication(): void
{
    if (!isset($_SESSION['user_id'])) {
        set_flash_message('Connectez-vous pour accéder à cette page.', 'error');
        header('Location: accueil.php');
        exit;
    }
}

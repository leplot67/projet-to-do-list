<?php
require __DIR__ . '/auth.php';

$messageFlash = take_flash_message();
$estConnecte = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Ma liste de tâches</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="accueil.php">Ma liste de tâches</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link active" href="accueil.php" aria-current="page">Accueil</a>
            <?php if ($estConnecte): ?>
                <span class="nav-link">Bonjour, <?= htmlspecialchars($_SESSION['identifiant'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                <form class="logout-form" method="post" action="deconnexion.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="nav-link nav-link-highlight" type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a class="nav-link" href="connexion.php">Connexion</a>
                <a class="nav-link nav-link-highlight" href="inscription.php">Inscription</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="hero">
        <?php if ($messageFlash !== null): ?>
            <p class="flash-message flash-<?= htmlspecialchars($messageFlash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="<?= ($messageFlash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                <?= htmlspecialchars($messageFlash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>
        <p class="eyebrow">Une organisation plus simple</p>
        <?php if ($estConnecte): ?>
            <h1>Bonjour, <?= htmlspecialchars($_SESSION['identifiant'] ?? '', ENT_QUOTES, 'UTF-8') ?> !</h1>
            <p class="hero-description">Content de vous revoir. Retrouvez votre espace et organisez vos tâches.</p>
            <a class="button" href="liste.php">Voir mes tâches</a>
        <?php else: ?>
            <h1>Vos tâches, en toute simplicité.</h1>
            <p class="hero-description">
                Organisez vos idées et gardez le cap sur ce qui compte, une tâche après l’autre.
            </p>
            <a class="button" href="inscription.php">Créer un compte</a>
        <?php endif; ?>
    </main>
</body>
</html>
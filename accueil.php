<?php
    session_start();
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
            <a class="nav-link" href="connexion.php">Connexion</a>
            <a class="nav-link nav-link-highlight" href="inscription.php">Inscription</a>
        </nav>
    </header>

    <main class="hero">
        <p class="eyebrow">Une organisation plus simple</p>
        <h1>Vos tâches, en toute simplicité.</h1>
        <p class="hero-description">
            Organisez vos idées et gardez le cap sur ce qui compte, une tâche après l’autre.
        </p>
        <a class="button" href="inscription.php">Créer un compte</a>
    </main>
</body>
</html>
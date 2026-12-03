<?php
require __DIR__ . '/auth.php';

$messageFlash = take_flash_message();
$estConnecte = isset($_SESSION['user_id']);
$statistiques = null;
$prochainesTaches = [];

if ($estConnecte) {
    require __DIR__ . '/connect.php';

    $requete = $pdo->prepare(
        'SELECT
            (SELECT COUNT(*) FROM liste WHERE utilisateur_id = :utilisateur_listes) AS nombre_listes,
            COUNT(CASE WHEN t.statut = \'a_faire\' THEN 1 END) AS taches_a_faire,
            COUNT(CASE WHEN t.statut = \'en_cours\' THEN 1 END) AS taches_en_cours,
            COUNT(CASE WHEN t.statut = \'terminee\' THEN 1 END) AS taches_terminees
         FROM liste AS l
         LEFT JOIN tache AS t ON t.liste_id = l.id
         WHERE l.utilisateur_id = :utilisateur_taches'
    );
    $requete->execute([
        'utilisateur_listes' => (int) $_SESSION['user_id'],
        'utilisateur_taches' => (int) $_SESSION['user_id'],
    ]);
    $statistiques = $requete->fetch();

    $requete = $pdo->prepare(
        'SELECT t.id, t.titre, t.echeance, l.id AS liste_id, l.nom AS liste_nom
         FROM tache AS t
         INNER JOIN liste AS l ON l.id = t.liste_id
         WHERE l.utilisateur_id = :utilisateur_id
           AND t.statut = \'a_faire\'
           AND t.echeance IS NOT NULL
         ORDER BY t.echeance, t.id
         LIMIT 5'
    );
    $requete->execute(['utilisateur_id' => (int) $_SESSION['user_id']]);
    $prochainesTaches = $requete->fetchAll();
}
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
            <a class="button" href="liste.php">Mes listes</a>
            <section class="dashboard" aria-labelledby="dashboard-title">
                <h2 id="dashboard-title">Votre tableau de bord</h2>
                <div class="dashboard-grid">
                    <article class="dashboard-card">
                        <span>Listes</span>
                        <strong><?= (int) $statistiques['nombre_listes'] ?></strong>
                    </article>
                    <article class="dashboard-card dashboard-card-todo">
                        <span>Tâches à faire</span>
                        <strong><?= (int) $statistiques['taches_a_faire'] ?></strong>
                    </article>
                    <article class="dashboard-card dashboard-card-progress">
                        <span>Tâches en cours</span>
                        <strong><?= (int) $statistiques['taches_en_cours'] ?></strong>
                    </article>
                    <article class="dashboard-card dashboard-card-done">
                        <span>Tâches terminées</span>
                        <strong><?= (int) $statistiques['taches_terminees'] ?></strong>
                    </article>
                </div>
                <section class="upcoming-tasks" aria-labelledby="upcoming-tasks-title">
                    <h2 id="upcoming-tasks-title">Vos 5 prochaines tâches à faire</h2>
                    <?php if ($prochainesTaches === []): ?>
                        <p class="upcoming-tasks-empty">Aucune tâche à faire avec une échéance définie.</p>
                    <?php else: ?>
                        <ul class="upcoming-task-list">
                            <?php foreach ($prochainesTaches as $tache): ?>
                                <li class="upcoming-task">
                                    <div>
                                        <h3><?= htmlspecialchars($tache['titre'], ENT_QUOTES, 'UTF-8') ?></h3>
                                        <a href="liste.php?id=<?= (int) $tache['liste_id'] ?>"><?= htmlspecialchars($tache['liste_nom'], ENT_QUOTES, 'UTF-8') ?></a>
                                    </div>
                                    <span class="upcoming-task-deadline">
                                        Échéance : <?= htmlspecialchars((new DateTimeImmutable($tache['echeance']))->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </section>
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
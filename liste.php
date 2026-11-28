<?php
require __DIR__ . '/auth.php';

require_authentication();

require __DIR__ . '/connect.php';

$utilisateurId = (int) $_SESSION['user_id'];
$estDetail = array_key_exists('id', $_GET);
$liste = null;
$taches = [];

if ($estDetail) {
    $listeId = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($listeId === false) {
        http_response_code(404);
    } else {
        $requete = $pdo->prepare(
            'SELECT id, nom FROM liste WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $requete->execute([
            'id' => $listeId,
            'utilisateur_id' => $utilisateurId,
        ]);
        $liste = $requete->fetch();

        if ($liste === false) {
            $liste = null;
            http_response_code(404);
        } else {
            $requete = $pdo->prepare(
                'SELECT titre, description, priorite, statut, echeance
                 FROM tache
                 WHERE liste_id = :liste_id
                 ORDER BY id'
            );
            $requete->execute(['liste_id' => $listeId]);
            $taches = $requete->fetchAll();
        }
    }
}

$estIntrouvable = $estDetail && ($liste === null);

if (!$estDetail) {
    $requete = $pdo->prepare(
        'SELECT l.id, l.nom, COUNT(t.id) AS nombre_taches,
                COALESCE(SUM(CASE WHEN t.statut = \'terminee\' THEN 1 ELSE 0 END), 0) AS taches_terminees
         FROM liste l
         LEFT JOIN tache t ON t.liste_id = l.id
         WHERE l.utilisateur_id = :utilisateur_id
         GROUP BY l.id, l.nom
         ORDER BY l.id'
    );
    $requete->execute(['utilisateur_id' => $utilisateurId]);
    $listes = $requete->fetchAll();
}

$libellesStatut = [
    'a_faire' => 'À faire',
    'en_cours' => 'En cours',
    'terminee' => 'Terminée',
];
$libellesPriorite = [
    'basse' => 'Basse',
    'moyenne' => 'Moyenne',
    'haute' => 'Haute',
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $estIntrouvable ? 'Liste introuvable' : ($estDetail ? htmlspecialchars($liste['nom'], ENT_QUOTES, 'UTF-8') : 'Mes listes') ?> - Ma liste de tâches</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="accueil.php">Ma liste de tâches</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link" href="accueil.php">Accueil</a>
            <a class="nav-link active" href="liste.php" aria-current="page">Mes listes</a>
            <span class="nav-link">Bonjour, <?= htmlspecialchars($_SESSION['identifiant'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
            <form class="logout-form" method="post" action="deconnexion.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="nav-link nav-link-highlight" type="submit">Déconnexion</button>
            </form>
        </nav>
    </header>

    <main class="content-page">
        <?php if ($estIntrouvable): ?>
            <section class="empty-state" aria-labelledby="page-title">
                <p class="eyebrow">Erreur 404</p>
                <h1 id="page-title">Liste introuvable</h1>
                <p>Cette liste n’existe pas ou vous n’avez pas accès à son contenu.</p>
                <a class="button" href="liste.php">Retour à Mes listes</a>
            </section>
        <?php elseif ($estDetail): ?>
            <a class="back-link" href="liste.php">← Retour à Mes listes</a>
            <h1 id="page-title"><?= htmlspecialchars($liste['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="page-description"><?= count($taches) ?> tâche<?= count($taches) === 1 ? '' : 's' ?></p>

            <?php if ($taches === []): ?>
                <section class="empty-state">
                    <p>Cette liste ne contient pas encore de tâches.</p>
                </section>
            <?php else: ?>
                <ul class="task-list">
                    <?php foreach ($taches as $tache): ?>
                        <li class="task-card">
                            <div class="task-heading">
                                <h2><?= htmlspecialchars($tache['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="task-badges">
                                    <span class="badge"><?= htmlspecialchars($libellesStatut[$tache['statut']] ?? $tache['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="badge badge-priority"><?= htmlspecialchars($libellesPriorite[$tache['priorite']] ?? $tache['priorite'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            <?php if ($tache['description'] !== null && $tache['description'] !== ''): ?>
                                <p><?= nl2br(htmlspecialchars($tache['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                            <?php if ($tache['echeance'] !== null): ?>
                                <p class="task-deadline">Échéance : <?= htmlspecialchars($tache['echeance'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php else: ?>
            <p class="eyebrow">Votre espace</p>
            <h1 id="page-title">Mes listes</h1>
            <p class="page-description">Retrouvez vos listes et leur avancement.</p>

            <?php if ($listes === []): ?>
                <section class="empty-state">
                    <p>Vous n’avez pas encore de liste.</p>
                </section>
            <?php else: ?>
                <ul class="list-grid">
                    <?php foreach ($listes as $item): ?>
                        <?php
                        $nombreTaches = (int) $item['nombre_taches'];
                        $tachesTerminees = (int) $item['taches_terminees'];
                        $avancement = $nombreTaches === 0 ? 0 : (int) round($tachesTerminees / $nombreTaches * 100);
                        ?>
                        <li class="list-card">
                            <h2><a href="liste.php?id=<?= (int) $item['id'] ?>"><?= htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8') ?></a></h2>
                            <p><?= $nombreTaches ?> tâche<?= $nombreTaches === 1 ? '' : 's' ?></p>
                            <div class="progress-label">
                                <span>Avancement</span>
                                <span><?= $avancement ?> %</span>
                            </div>
                            <div class="progress-track" role="progressbar" aria-label="Avancement de <?= htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $avancement ?>">
                                <span style="width: <?= $avancement ?>%"></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
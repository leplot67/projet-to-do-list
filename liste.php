<?php
require __DIR__ . '/auth.php';

require_authentication();

require __DIR__ . '/connect.php';

function lire_id_positif($valeur): ?int
{
    if (!is_string($valeur)) {
        return null;
    }

    $id = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

function rediriger_apres_operation(string $message, string $type = 'success', ?int $listeId = null): void
{
    set_flash_message($message, $type);
    $destination = $listeId === null ? 'liste.php' : 'liste.php?id=' . $listeId;
    header('Location: ' . $destination, true, 303);
    exit;
}

$utilisateurId = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? null;
    $listeIdPost = lire_id_positif($_POST['liste_id'] ?? null);

    if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        rediriger_apres_operation('Le formulaire a expiré. Veuillez réessayer.', 'error', $listeIdPost);
    }

    if (!is_string($action)) {
        rediriger_apres_operation('La demande est invalide.', 'error', $listeIdPost);
    }

    if ($action === 'creer_liste') {
        $nom = $_POST['titre'] ?? null;
        $nom = is_string($nom) ? trim($nom) : '';

        if ($nom === '') {
            rediriger_apres_operation('Le titre de la liste ne peut pas être vide.', 'error');
        }
        if (preg_match('/\A.{1,100}\z/us', $nom) !== 1) {
            rediriger_apres_operation('Le titre de la liste ne doit pas dépasser 100 caractères.', 'error');
        }

        $requete = $pdo->prepare(
            'INSERT INTO liste (nom, utilisateur_id) VALUES (:nom, :utilisateur_id)'
        );
        $requete->execute([
            'nom' => $nom,
            'utilisateur_id' => $utilisateurId,
        ]);
        rediriger_apres_operation('La liste a été créée.');
    }

    if ($action === 'modifier_liste' || $action === 'supprimer_liste') {
        if ($listeIdPost === null) {
            rediriger_apres_operation('La liste demandée est invalide.', 'error');
        }

        if ($action === 'supprimer_liste') {
            $requete = $pdo->prepare(
                'DELETE FROM liste WHERE id = :id AND utilisateur_id = :utilisateur_id'
            );
            $requete->execute([
                'id' => $listeIdPost,
                'utilisateur_id' => $utilisateurId,
            ]);

            if ($requete->rowCount() !== 1) {
                rediriger_apres_operation('Liste introuvable ou accès refusé.', 'error');
            }

            rediriger_apres_operation('La liste et ses tâches ont été supprimées.');
        }

        $nom = $_POST['titre'] ?? null;
        $nom = is_string($nom) ? trim($nom) : '';

        if ($nom === '') {
            rediriger_apres_operation('Le titre de la liste ne peut pas être vide.', 'error', $listeIdPost);
        }
        if (preg_match('/\A.{1,100}\z/us', $nom) !== 1) {
            rediriger_apres_operation('Le titre de la liste ne doit pas dépasser 100 caractères.', 'error', $listeIdPost);
        }

        $requete = $pdo->prepare(
            'UPDATE liste SET nom = :nom WHERE id = :id AND utilisateur_id = :utilisateur_id'
        );
        $requete->execute([
            'nom' => $nom,
            'id' => $listeIdPost,
            'utilisateur_id' => $utilisateurId,
        ]);

        if ($requete->rowCount() === 0) {
            $verification = $pdo->prepare(
                'SELECT id FROM liste WHERE id = :id AND utilisateur_id = :utilisateur_id'
            );
            $verification->execute([
                'id' => $listeIdPost,
                'utilisateur_id' => $utilisateurId,
            ]);
            if ($verification->fetch() === false) {
                rediriger_apres_operation('Liste introuvable ou accès refusé.', 'error');
            }
        }

        rediriger_apres_operation('Le nom de la liste a été modifié.', 'success', $listeIdPost);
    }

    if (in_array($action, ['ajouter_tache', 'supprimer_tache', 'modifier_statut'], true)) {
        $tacheId = lire_id_positif($_POST['tache_id'] ?? null);

        if ($listeIdPost === null || ($action !== 'ajouter_tache' && $tacheId === null)) {
            rediriger_apres_operation('La tâche demandée est invalide.', 'error', $listeIdPost);
        }

        if ($action === 'ajouter_tache') {
            $titre = $_POST['titre'] ?? null;
            $titre = is_string($titre) ? trim($titre) : '';
            $priorite = $_POST['priorite'] ?? null;

            if ($titre === '') {
                rediriger_apres_operation('Le titre de la tâche ne peut pas être vide.', 'error', $listeIdPost);
            }
            if (preg_match('/\A.{1,255}\z/us', $titre) !== 1) {
                rediriger_apres_operation('Le titre de la tâche ne doit pas dépasser 255 caractères.', 'error', $listeIdPost);
            }
            if (!is_string($priorite) || !in_array($priorite, ['basse', 'moyenne', 'haute'], true)) {
                rediriger_apres_operation('La priorité sélectionnée est invalide.', 'error', $listeIdPost);
            }

            $requete = $pdo->prepare(
                'INSERT INTO tache (liste_id, titre, priorite)
                 SELECT l.id, :titre, :priorite
                 FROM liste l
                 WHERE l.id = :liste_id AND l.utilisateur_id = :utilisateur_id'
            );
            $requete->execute([
                'titre' => $titre,
                'priorite' => $priorite,
                'liste_id' => $listeIdPost,
                'utilisateur_id' => $utilisateurId,
            ]);

            if ($requete->rowCount() !== 1) {
                rediriger_apres_operation('Liste introuvable ou accès refusé.', 'error');
            }

            rediriger_apres_operation('La tâche a été ajoutée.', 'success', $listeIdPost);
        }

        if ($action === 'supprimer_tache') {
            $requete = $pdo->prepare(
                'DELETE t
                 FROM tache AS t
                 INNER JOIN liste AS l ON l.id = t.liste_id
                 WHERE t.id = :tache_id
                   AND t.liste_id = :liste_id
                   AND l.utilisateur_id = :utilisateur_id'
            );
            $requete->execute([
                'tache_id' => $tacheId,
                'liste_id' => $listeIdPost,
                'utilisateur_id' => $utilisateurId,
            ]);

            if ($requete->rowCount() !== 1) {
                rediriger_apres_operation('Tâche introuvable ou accès refusé.', 'error', $listeIdPost);
            }

            rediriger_apres_operation('La tâche a été supprimée.', 'success', $listeIdPost);
        }

        $statut = $_POST['statut'] ?? null;
        if (!is_string($statut) || !in_array($statut, ['a_faire', 'en_cours', 'terminee'], true)) {
            rediriger_apres_operation('Le statut sélectionné est invalide.', 'error', $listeIdPost);
        }

        $requete = $pdo->prepare(
            'UPDATE tache AS t
             INNER JOIN liste AS l ON l.id = t.liste_id
             SET t.statut = :statut
             WHERE t.id = :tache_id
               AND t.liste_id = :liste_id
               AND l.utilisateur_id = :utilisateur_id'
        );
        $requete->execute([
            'statut' => $statut,
            'tache_id' => $tacheId,
            'liste_id' => $listeIdPost,
            'utilisateur_id' => $utilisateurId,
        ]);

        if ($requete->rowCount() === 0) {
            $verification = $pdo->prepare(
                'SELECT t.id
                 FROM tache AS t
                 INNER JOIN liste AS l ON l.id = t.liste_id
                 WHERE t.id = :tache_id
                   AND t.liste_id = :liste_id
                   AND l.utilisateur_id = :utilisateur_id'
            );
            $verification->execute([
                'tache_id' => $tacheId,
                'liste_id' => $listeIdPost,
                'utilisateur_id' => $utilisateurId,
            ]);
            if ($verification->fetch() === false) {
                rediriger_apres_operation('Tâche introuvable ou accès refusé.', 'error', $listeIdPost);
            }
        }

        rediriger_apres_operation('Le statut de la tâche a été modifié.', 'success', $listeIdPost);
    }

    rediriger_apres_operation('Cette opération n’est pas reconnue.', 'error', $listeIdPost);
}

$messageFlash = take_flash_message();
$estDetail = array_key_exists('id', $_GET);
$liste = null;
$taches = [];

if ($estDetail) {
    $listeId = lire_id_positif($_GET['id']);

    if ($listeId === null) {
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
                'SELECT id, titre, description, priorite, statut, echeance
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
        <?php if ($messageFlash !== null): ?>
            <p class="flash-message flash-<?= htmlspecialchars($messageFlash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="<?= ($messageFlash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>">
                <?= htmlspecialchars($messageFlash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($estIntrouvable): ?>
            <section class="empty-state" aria-labelledby="page-title">
                <p class="eyebrow">Erreur 404</p>
                <h1 id="page-title">Liste introuvable</h1>
                <p>Cette liste n’existe pas ou vous n’avez pas accès à son contenu.</p>
                <a class="button" href="liste.php">Retour à Mes listes</a>
            </section>
        <?php elseif ($estDetail): ?>
            <section class="page-heading page-heading-detail">
                <div>
                    <a class="back-link" href="liste.php">← Retour à Mes listes</a>
                    <p class="eyebrow">Votre espace</p>
                    <h1 id="page-title"><?= htmlspecialchars($liste['nom'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="page-description">Gérez les tâches et leur avancement.</p>
                </div>
                <div class="heading-count">
                    <strong><?= count($taches) ?></strong>
                    <span>tâche<?= count($taches) === 1 ? '' : 's' ?></span>
                </div>
            </section>

            <section class="manage-panel" aria-label="Gérer cette liste">
                <details>
                    <summary>Modifier le nom de la liste</summary>
                    <form class="manage-form" method="post" action="liste.php?id=<?= (int) $liste['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="modifier_liste">
                        <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                        <label class="visually-hidden" for="modifier-liste-titre">Nouveau nom de la liste</label>
                        <input id="modifier-liste-titre" type="text" name="titre" maxlength="100" value="<?= htmlspecialchars($liste['nom'], ENT_QUOTES, 'UTF-8') ?>" required>
                        <button class="small-button" type="submit">Enregistrer</button>
                    </form>
                </details>
                <form class="manage-form" method="post" action="liste.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="supprimer_liste">
                    <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                    <button class="danger-button" type="submit">Supprimer cette liste et ses tâches</button>
                </form>
            </section>

            <section class="manage-panel" aria-labelledby="add-task-title">
                <h2 id="add-task-title">Ajouter une tâche</h2>
                <form class="manage-form" method="post" action="liste.php?id=<?= (int) $liste['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="ajouter_tache">
                    <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                    <label class="visually-hidden" for="nouvelle-tache-titre">Titre de la tâche</label>
                    <input id="nouvelle-tache-titre" type="text" name="titre" maxlength="255" placeholder="Titre de la tâche" required>
                    <label class="visually-hidden" for="nouvelle-tache-priorite">Priorité</label>
                    <select id="nouvelle-tache-priorite" name="priorite" required>
                        <option value="basse">Basse</option>
                        <option value="moyenne" selected>Moyenne</option>
                        <option value="haute">Haute</option>
                    </select>
                    <button class="small-button" type="submit">Ajouter</button>
                </form>
            </section>

            <?php if ($taches === []): ?>
                <section class="empty-state">
                    <p>Cette liste ne contient pas encore de tâches.</p>
                </section>
            <?php else: ?>
                <ul class="task-list">
                    <?php foreach ($taches as $tache): ?>
                        <li class="task-card task-card-status-<?= htmlspecialchars($tache['statut'], ENT_QUOTES, 'UTF-8') ?>">
                            <div class="task-heading">
                                <h2><?= htmlspecialchars($tache['titre'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="task-badges">
                                    <span class="task-meta-label">État</span>
                                    <span class="badge status-badge status-<?= htmlspecialchars($tache['statut'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libellesStatut[$tache['statut']] ?? $tache['statut'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="task-meta-label">Priorité</span>
                                    <span class="badge badge-priority priority-<?= htmlspecialchars($tache['priorite'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($libellesPriorite[$tache['priorite']] ?? $tache['priorite'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            <?php if ($tache['description'] !== null && $tache['description'] !== ''): ?>
                                <p><?= nl2br(htmlspecialchars($tache['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                            <?php if ($tache['echeance'] !== null): ?>
                                <p class="task-deadline">Échéance : <?= htmlspecialchars($tache['echeance'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php endif; ?>
                            <div class="task-actions">
                                <form class="manage-form" method="post" action="liste.php?id=<?= (int) $liste['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="modifier_statut">
                                    <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                                    <input type="hidden" name="tache_id" value="<?= (int) $tache['id'] ?>">
                                    <label class="visually-hidden" for="statut-tache-<?= (int) $tache['id'] ?>">Statut de la tâche</label>
                                    <select id="statut-tache-<?= (int) $tache['id'] ?>" name="statut">
                                        <?php foreach ($libellesStatut as $valeurStatut => $libelleStatut): ?>
                                            <option value="<?= htmlspecialchars($valeurStatut, ENT_QUOTES, 'UTF-8') ?>" <?= $tache['statut'] === $valeurStatut ? 'selected' : '' ?>><?= htmlspecialchars($libelleStatut, ENT_QUOTES, 'UTF-8') ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="small-button" type="submit">Modifier l’état</button>
                                </form>
                                <form class="manage-form" method="post" action="liste.php?id=<?= (int) $liste['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="supprimer_tache">
                                    <input type="hidden" name="liste_id" value="<?= (int) $liste['id'] ?>">
                                    <input type="hidden" name="tache_id" value="<?= (int) $tache['id'] ?>">
                                    <button class="danger-button" type="submit">Supprimer</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php else: ?>
            <section class="page-heading">
                <div>
                    <p class="eyebrow">Votre espace</p>
                    <h1 id="page-title">Mes listes</h1>
                    <p class="page-description">Retrouvez vos listes et suivez votre avancement.</p>
                </div>
            </section>

            <section class="manage-panel" aria-labelledby="add-list-title">
                <h2 id="add-list-title">Créer une liste</h2>
                <form class="manage-form" method="post" action="liste.php">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="creer_liste">
                    <label class="visually-hidden" for="nouvelle-liste-titre">Nom de la liste</label>
                    <input id="nouvelle-liste-titre" type="text" name="titre" maxlength="100" placeholder="Nom de la liste" required>
                    <button class="small-button" type="submit">Créer</button>
                </form>
            </section>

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
                            <div class="list-card-heading">
                                <h2><?= htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <div class="list-card-actions">
                                    <a class="small-button list-open-button" href="liste.php?id=<?= (int) $item['id'] ?>">Afficher les tâches</a>
                                    <details class="rename-details">
                                        <summary class="small-button rename-toggle">Renommer</summary>
                                        <form class="manage-form rename-form" method="post" action="liste.php">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="modifier_liste">
                                            <input type="hidden" name="liste_id" value="<?= (int) $item['id'] ?>">
                                            <label class="visually-hidden" for="renommer-liste-<?= (int) $item['id'] ?>">Nouveau nom de la liste</label>
                                            <input id="renommer-liste-<?= (int) $item['id'] ?>" type="text" name="titre" maxlength="100" value="<?= htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8') ?>" required>
                                            <button class="small-button" type="submit">Enregistrer</button>
                                        </form>
                                    </details>
                                </div>
                            </div>
                            <p class="list-card-summary"><?= $nombreTaches ?> tâche<?= $nombreTaches === 1 ? '' : 's' ?> au total</p>
                            <div class="progress-label">
                                <span>Avancement</span>
                                <span><?= $avancement ?> %</span>
                            </div>
                            <div class="progress-track" role="progressbar" aria-label="Avancement de <?= htmlspecialchars($item['nom'], ENT_QUOTES, 'UTF-8') ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $avancement ?>">
                                <span style="width: <?= $avancement ?>%"></span>
                            </div>
                            <div class="list-management">
                                <form class="manage-form" method="post" action="liste.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="supprimer_liste">
                                    <input type="hidden" name="liste_id" value="<?= (int) $item['id'] ?>">
                                    <button class="danger-button" type="submit">Supprimer la liste</button>
                                </form>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</body>
</html>
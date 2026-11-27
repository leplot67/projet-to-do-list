<?php
require __DIR__ . '/auth.php';

require_guest();

require __DIR__ . '/connect.php';

$identifiant = '';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiantSaisi = $_POST['identifiant'] ?? '';
    $identifiant = is_string($identifiantSaisi) ? trim($identifiantSaisi) : '';
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';
    $jeton = $_POST['csrf_token'] ?? '';

    if (!is_valid_csrf_token($jeton)) {
        $erreur = 'Le formulaire a expiré. Veuillez réessayer.';
    } elseif (preg_match('/\A.{1,100}\z/us', $identifiant) !== 1) {
        $erreur = 'Veuillez saisir un identifiant de 1 à 100 caractères.';
    } elseif (!is_string($motDePasse) || preg_match('/\A.{8,}\z/us', $motDePasse) !== 1) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (!is_string($confirmation) || $motDePasse !== $confirmation) {
        $erreur = 'Les deux mots de passe ne correspondent pas.';
    } else {
        $requete = $pdo->prepare(
            'INSERT INTO utilisateur (identifiant, mdp_hash) VALUES (:identifiant, :mdp_hash)'
        );

        try {
            $requete->execute([
                'identifiant' => $identifiant,
                'mdp_hash' => password_hash($motDePasse, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            $erreur = 'Cet identifiant est déjà utilisé. Choisissez-en un autre.';
        }

        if ($erreur === '') {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $pdo->lastInsertId();
            $_SESSION['identifiant'] = $identifiant;
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            set_flash_message('Inscription réussie. Bienvenue !', 'success');
            header('Location: accueil.php', true, 303);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Ma liste de tâches</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="accueil.php">Ma liste de tâches</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link" href="accueil.php">Accueil</a>
            <a class="nav-link" href="connexion.php">Connexion</a>
            <a class="nav-link nav-link-highlight active" href="inscription.php" aria-current="page">Inscription</a>
        </nav>
    </header>

    <main class="form-page">
        <section class="form-card" aria-labelledby="form-title">
            <p class="eyebrow">Commencez maintenant</p>
            <h1 id="form-title">Créer un compte</h1>
            <p class="form-description">Inscrivez-vous pour organiser vos tâches.</p>

            <?php if (($messageFlash = take_flash_message()) !== null): ?>
                <p class="flash-message flash-<?= htmlspecialchars($messageFlash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status">
                    <?= htmlspecialchars($messageFlash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($erreur !== ''): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="inscription.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                <label for="identifiant">Identifiant</label>
                <input
                    type="text"
                    id="identifiant"
                    name="identifiant"
                    value="<?= htmlspecialchars($identifiant, ENT_QUOTES, 'UTF-8') ?>"
                    maxlength="100"
                    autocomplete="username"
                    required
                >

                <label for="mot_de_passe">Mot de passe</label>
                <input
                    type="password"
                    id="mot_de_passe"
                    name="mot_de_passe"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <label for="confirmation">Confirmer le mot de passe</label>
                <input
                    type="password"
                    id="confirmation"
                    name="confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >

                <button class="button form-submit" type="submit">Créer mon compte</button>
            </form>

            <p class="form-footer">Vous avez déjà un compte ? <a href="connexion.php">Connectez-vous</a></p>
        </section>
    </main>
</body>
</html>
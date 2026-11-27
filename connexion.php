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
    $jeton = $_POST['csrf_token'] ?? '';

    if (!is_valid_csrf_token($jeton)) {
        $erreur = 'Le formulaire a expiré. Veuillez réessayer.';
    } elseif ($identifiant === '' || !is_string($motDePasse) || $motDePasse === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        $requete = $pdo->prepare(
            'SELECT id, identifiant, mdp_hash FROM utilisateur WHERE identifiant = :identifiant'
        );
        $requete->execute(['identifiant' => $identifiant]);
        $utilisateur = $requete->fetch();

        if ($utilisateur && password_verify($motDePasse, $utilisateur['mdp_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $utilisateur['id'];
            $_SESSION['identifiant'] = $utilisateur['identifiant'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            set_flash_message('Connexion réussie.', 'success');
            header('Location: accueil.php', true, 303);
            exit;
        }

        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Ma liste de tâches</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="accueil.php">Ma liste de tâches</a>
        <nav class="main-nav" aria-label="Navigation principale">
            <a class="nav-link" href="accueil.php">Accueil</a>
            <a class="nav-link active" href="connexion.php" aria-current="page">Connexion</a>
            <a class="nav-link nav-link-highlight" href="inscription.php">Inscription</a>
        </nav>
    </header>

    <main class="form-page">
        <section class="form-card" aria-labelledby="form-title">
            <p class="eyebrow">Ravi de vous revoir</p>
            <h1 id="form-title">Connexion</h1>
            <p class="form-description">Connectez-vous pour retrouver vos tâches.</p>

            <?php if (($messageFlash = take_flash_message()) !== null): ?>
                <p class="flash-message flash-<?= htmlspecialchars($messageFlash['type'] ?? 'info', ENT_QUOTES, 'UTF-8') ?>" role="status">
                    <?= htmlspecialchars($messageFlash['message'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($erreur !== ''): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="connexion.php">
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
                    autocomplete="current-password"
                    required
                >

                <button class="button form-submit" type="submit">Se connecter</button>
            </form>

            <p class="form-footer">Pas encore de compte ? <a href="inscription.php">Inscrivez-vous</a></p>
        </section>
    </main>
</body>
</html>
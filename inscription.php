<?php
session_start();
require __DIR__ . '/config/db.php';

$erreurs = [];
$succes  = false;

$nom = $prenom = $email = $poste = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom      = trim($_POST['nom'] ?? '');
    $prenom   = trim($_POST['prenom'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $poste    = trim($_POST['poste'] ?? '');
    $mdp      = $_POST['mot_de_passe'] ?? '';
    $mdpConf  = $_POST['mot_de_passe_confirmation'] ?? '';

    if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
        $erreurs[] = 'Merci de remplir tous les champs obligatoires.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse email n'est pas valide.";
    }
    if (strlen($mdp) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }
    if ($mdp !== $mdpConf) {
        $erreurs[] = 'Les mots de passe ne correspondent pas.';
    }

    if (empty($erreurs)) {
        $stmt = $pdo->prepare('SELECT id FROM employes WHERE email = :email');
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $erreurs[] = 'Un compte existe déjà avec cet email.';
        }
    }

    if (empty($erreurs)) {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO employes (nom, prenom, email, mot_de_passe, poste)
             VALUES (:nom, :prenom, :email, :mdp, :poste)'
        );
        $stmt->execute([
            'nom'    => $nom,
            'prenom' => $prenom,
            'email'  => $email,
            'mdp'    => $hash,
            'poste'  => $poste ?: null,
        ]);
        $succes = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Inscription — BRASSERIE</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Work+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">

<div class="auth-card">
    <a href="index.php" class="brand auth-card__brand">
        <span class="brand__mark">B</span>
        <span class="brand__name">BRASSERIE</span>
    </a>

    <h1>Créer un compte</h1>
    <p class="auth-card__sub">Réservé aux employés de BRASSERIE.</p>

    <?php if ($succes): ?>
        <p class="auth-success">Compte créé avec succès. <a href="connexion.php">Se connecter</a></p>
    <?php else: ?>

        <?php if (!empty($erreurs)): ?>
            <ul class="auth-alert">
                <?php foreach ($erreurs as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" class="auth-form">
            <div class="auth-form__row">
                <div>
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" required value="<?php echo htmlspecialchars($prenom); ?>">
                </div>
                <div>
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($nom); ?>">
                </div>
            </div>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($email); ?>">

            <label for="poste">Poste (optionnel)</label>
            <input type="text" id="poste" name="poste" value="<?php echo htmlspecialchars($poste); ?>">

            <div class="auth-form__row">
                <div>
                    <label for="mot_de_passe">Mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" required minlength="8">
                </div>
                <div>
                    <label for="mot_de_passe_confirmation">Confirmation</label>
                    <input type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" required minlength="8">
                </div>
            </div>

            <button type="submit" class="btn btn--solid btn--lg auth-form__submit">Créer mon compte</button>
        </form>

        <p class="auth-card__footer">Déjà un compte ? <a href="connexion.php">Se connecter</a></p>

    <?php endif; ?>
</div>

</body>
</html>

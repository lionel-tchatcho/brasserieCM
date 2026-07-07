<?php
session_start();
require __DIR__ . '/config/db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $motDePasse === '') {
        $erreur = 'Merci de renseigner votre email et votre mot de passe.';
    } else {
        $stmt = $pdo->prepare('SELECT id, prenom, nom, mot_de_passe FROM employes WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $employe = $stmt->fetch();

        if ($employe && password_verify($motDePasse, $employe['mot_de_passe'])) {
            $_SESSION['employe_id']     = $employe['id'];
            $_SESSION['employe_prenom'] = $employe['prenom'];
            header('Location: index.php');
            exit;
        }

        $erreur = 'Email ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion — BRASSERIE</title>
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

    <h1>Connexion</h1>
    <p class="auth-card__sub">Accédez à vos projets et vos tâches.</p>

    <?php if ($erreur): ?>
        <p class="auth-alert"><?php echo htmlspecialchars($erreur); ?></p>
    <?php endif; ?>

    <form method="post" class="auth-form">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required autofocus
               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit" class="btn btn--solid btn--lg auth-form__submit">Se connecter</button>
    </form>

    <p class="auth-card__footer">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
</div>

</body>
</html>

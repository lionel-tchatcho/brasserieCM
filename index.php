<?php
session_start();
require __DIR__ . '/config/db.php';

// --- Accès réservé aux employés connectés ---
if (empty($_SESSION['employe_id'])) {
    header('Location: connexion.php');
    exit;
}
$employeId = (int) $_SESSION['employe_id'];

// --- Informations de l'employé ---
$stmt = $pdo->prepare('SELECT prenom, nom, poste FROM employes WHERE id = :id');
$stmt->execute(['id' => $employeId]);
$employe = $stmt->fetch();
if (!$employe) {
    header('Location: deconnexion.php');
    exit;
}

// --- Projets attribués à l'employé ---
$stmt = $pdo->prepare(
    "SELECT p.id, p.nom, p.client, p.statut, p.avancement, p.date_echeance
     FROM projets p
     INNER JOIN projet_employe pe ON pe.projet_id = p.id
     WHERE pe.employe_id = :employe_id
     ORDER BY p.date_echeance ASC"
);
$stmt->execute(['employe_id' => $employeId]);
$projets = $stmt->fetchAll();

// --- Tâches attribuées à l'employé ---
$stmt = $pdo->prepare(
    "SELECT t.id, t.titre, t.priorite, t.fait, t.date_echeance, p.nom AS projet_nom
     FROM taches t
     INNER JOIN projets p ON p.id = t.projet_id
     WHERE t.employe_id = :employe_id
     ORDER BY t.fait ASC, t.date_echeance ASC"
);
$stmt->execute(['employe_id' => $employeId]);
$taches = $stmt->fetchAll();

// --- Statistiques ---
$nbProjets = count($projets);
$nbTaches  = count($taches);
$nbTachesFaites = count(array_filter($taches, fn($t) => (int) $t['fait'] === 1));
$tauxRespect = $nbTaches > 0 ? round(($nbTachesFaites / $nbTaches) * 100) : 0;

// --- Jauges du hero : jusqu'à 3 projets en cours, les plus urgents ---
$projetsEnCours = array_values(array_filter($projets, fn($p) => $p['statut'] !== 'termine'));
$gauges = array_slice($projetsEnCours, 0, 3);

$labelsStatut = [
    'en-cours'   => 'En cours',
    'a-demarrer' => 'À démarrer',
    'termine'    => 'Terminé',
];

function formaterDate(?string $date): string {
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '—';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BRASSERIE — Espace employé</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600;9..144,700&family=Work+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <div class="navbar__inner">
        <a href="#" class="brand">
            <span class="brand__mark">B</span>
            <span class="brand__name">BRASSERIE</span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Ouvrir le menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-links" id="navLinks">
            <a href="#accueil" class="nav-links__item is-active">Accueil</a>
            <a href="#a-propos" class="nav-links__item">À propos</a>
            <a href="#contact" class="nav-links__item">Nous contacter</a>
        </nav>

        <div class="navbar__auth">
            <span class="navbar__salut">Bonjour, <?php echo htmlspecialchars($employe['prenom']); ?></span>
            <a href="deconnexion.php" class="btn btn--solid">Déconnexion</a>
        </div>
    </div>
</header>

<main id="accueil">

    <!-- HERO -->
    <section class="hero">
        <div class="hero__grain" aria-hidden="true"></div>
        <div class="hero__inner">
            <div class="hero__text">
                <p class="eyebrow">Espace employé</p>
                <h1>Bonjour <?php echo htmlspecialchars($employe['prenom']); ?>.<br>Voici votre cave à projets.</h1>
                <p class="hero__sub">Consultez en un coup d'œil l'avancement de vos projets et la liste de vos tâches attribuées — mises à jour en temps réel par vos responsables.</p>
                <div class="hero__cta">
                    <a href="#projets" class="btn btn--solid btn--lg">Voir mes projets</a>
                    <a href="#taches" class="btn btn--outline btn--lg">Voir mes tâches</a>
                </div>
            </div>

            <div class="hero__gauge-card">
                <p class="gauge-card__label">Charge de la semaine</p>
                <?php if (empty($gauges)): ?>
                    <p class="gauge-card__vide">Aucun projet en cours pour le moment.</p>
                <?php else: ?>
                <div class="gauges">
                    <?php foreach ($gauges as $g):
                        $circ = 251.2;
                        $valeur = (int) $g['avancement'];
                        $offset = $circ - ($circ * $valeur / 100);
                    ?>
                    <div class="gauge" data-value="<?php echo $valeur; ?>">
                        <svg viewBox="0 0 100 100">
                            <circle class="gauge__track" cx="50" cy="50" r="40"></circle>
                            <circle class="gauge__fill" cx="50" cy="50" r="40"
                                style="stroke-dashoffset:<?php echo $circ; ?>"
                                data-offset="<?php echo $offset; ?>"></circle>
                        </svg>
                        <div class="gauge__value"><?php echo $valeur; ?>%</div>
                        <div class="gauge__label"><?php echo htmlspecialchars($g['nom']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- STATS -->
    <section class="stats">
        <div class="stats__inner">
            <div class="stat">
                <span class="stat__value"><?php echo $nbProjets; ?></span>
                <span class="stat__label">Projets attribués</span>
            </div>
            <div class="stat">
                <span class="stat__value"><?php echo $nbTaches; ?></span>
                <span class="stat__label">Tâches en cours</span>
            </div>
            <div class="stat">
                <span class="stat__value"><?php echo $tauxRespect; ?>%</span>
                <span class="stat__label">Tâches terminées</span>
            </div>
            <div class="stat">
                <span class="stat__value"><?php echo htmlspecialchars($employe['poste'] ?? '—'); ?></span>
                <span class="stat__label">Poste</span>
            </div>
        </div>
    </section>

    <!-- PROJETS -->
    <section class="section" id="projets">
        <div class="section__head">
            <p class="eyebrow">Mes projets</p>
            <h2>Ce qui mijote en ce moment</h2>
        </div>

        <?php if (empty($projets)): ?>
            <p class="etat-vide">Aucun projet ne vous a été attribué pour le moment.</p>
        <?php else: ?>
        <div class="projets-grid">
            <?php foreach ($projets as $p): ?>
            <article class="projet-card" data-statut="<?php echo $p['statut']; ?>">
                <div class="projet-card__top">
                    <span class="badge badge--<?php echo $p['statut']; ?>"><?php echo $labelsStatut[$p['statut']]; ?></span>
                    <span class="projet-card__echeance">Échéance : <?php echo formaterDate($p['date_echeance']); ?></span>
                </div>
                <h3><?php echo htmlspecialchars($p['nom']); ?></h3>
                <p class="projet-card__client"><?php echo htmlspecialchars($p['client'] ?? '—'); ?></p>

                <div class="progress">
                    <div class="progress__bar" data-fill="<?php echo (int) $p['avancement']; ?>"></div>
                </div>
                <div class="progress__meta">
                    <span><?php echo (int) $p['avancement']; ?>% terminé</span>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </section>

    <!-- TACHES -->
    <section class="section section--muted" id="taches">
        <div class="section__head">
            <p class="eyebrow">Mes tâches</p>
            <h2>À faire, dans l'ordre</h2>
        </div>

        <?php if (empty($taches)): ?>
            <p class="etat-vide">Aucune tâche ne vous a été attribuée pour le moment.</p>
        <?php else: ?>

        <div class="taches-filtres" role="tablist">
            <button class="filtre is-active" data-filtre="toutes">Toutes</button>
            <button class="filtre" data-filtre="en-attente">En attente</button>
            <button class="filtre" data-filtre="faites">Terminées</button>
        </div>

        <ul class="taches-liste">
            <?php foreach ($taches as $t): ?>
            <li class="tache <?php echo $t['fait'] ? 'is-done' : ''; ?>"
                data-fait="<?php echo $t['fait'] ? '1' : '0'; ?>"
                data-id="<?php echo (int) $t['id']; ?>">
                <span class="tache__check" aria-hidden="true"></span>
                <div class="tache__corps">
                    <p class="tache__titre"><?php echo htmlspecialchars($t['titre']); ?></p>
                    <p class="tache__projet"><?php echo htmlspecialchars($t['projet_nom']); ?></p>
                </div>
                <span class="tache__priorite tache__priorite--<?php echo $t['priorite']; ?>"><?php echo ucfirst($t['priorite']); ?></span>
                <span class="tache__echeance"><?php echo formaterDate($t['date_echeance']); ?></span>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>

    <!-- A PROPOS -->
    <section class="section" id="a-propos">
        <div class="apropos">
            <div class="apropos__texte">
                <p class="eyebrow">À propos</p>
                <h2>Un outil pensé pour la cave, pas pour le bureau</h2>
                <p>BRASSERIE relie chaque étape de production — du brassage à la mise en bouteille — à une seule plateforme claire. Chaque employé retrouve ici uniquement ce qui le concerne : ses projets, ses tâches, ses échéances.</p>
            </div>
            <div class="apropos__points">
                <div class="point">
                    <span class="point__num">01</span>
                    <p>Attribution des tâches par les responsables de production</p>
                </div>
                <div class="point">
                    <span class="point__num">02</span>
                    <p>Suivi d'avancement mis à jour à chaque étape validée</p>
                </div>
                <div class="point">
                    <span class="point__num">03</span>
                    <p>Historique conservé pour chaque cuvée et chaque équipe</p>
                </div>
            </div>
        </div>
    </section>

</main>

<footer class="footer" id="contact">
    <div class="footer__inner">
        <div class="footer__brand">
            <span class="brand__mark brand__mark--small">B</span>
            <span class="brand__name">BRASSERIE</span>
        </div>
        <div class="footer__contact">
            <p>Service informatique interne</p>
            <p><a href="mailto:support@brasserie.local">support@brasserie.local</a> — Poste 214</p>
        </div>
        <p class="footer__copy">© <?php echo date('Y'); ?> BRASSERIE. Espace réservé aux employés.</p>
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>

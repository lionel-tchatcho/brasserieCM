<?php
/**
 * seed.php — Insère des données d'exemple dans la base BRASSERIE.
 * À exécuter UNE SEULE FOIS (php seed.php ou via le navigateur),
 * puis à supprimer ou protéger en production.
 */

require __DIR__ . '/config/db.php';

try {
    $pdo->beginTransaction();

    // ---------- Employé de démonstration ----------
    $motDePasseHash = password_hash('motdepasse123', PASSWORD_DEFAULT);

    $stmt = $pdo->prepare(
        "INSERT INTO employes (nom, prenom, email, mot_de_passe, poste)
         VALUES (:nom, :prenom, :email, :mdp, :poste)"
    );
    $stmt->execute([
        'nom'    => 'Doumbia',
        'prenom' => 'Camille',
        'email'  => 'camille.doumbia@brasserie.local',
        'mdp'    => $motDePasseHash,
        'poste'  => 'Chef de production',
    ]);
    $employeId = (int) $pdo->lastInsertId();

    // ---------- Projets ----------
    $projets = [
        ['nom' => 'Cuvée Ambrée — Lot 24',            'client' => 'Brasserie Nord',      'statut' => 'en-cours',   'avancement' => 82,  'echeance' => '2026-07-18'],
        ['nom' => 'Refonte étiquettes IPA',            'client' => 'Service Marketing',   'statut' => 'en-cours',   'avancement' => 45,  'echeance' => '2026-07-25'],
        ['nom' => 'Audit ligne de mise en bouteille',  'client' => 'Direction technique', 'statut' => 'a-demarrer','avancement' => 12,  'echeance' => '2026-08-02'],
        ['nom' => 'Cuvée Hiver — Prototype',           'client' => 'R&D',                 'statut' => 'termine',   'avancement' => 100, 'echeance' => '2026-06-30'],
    ];

    $stmtProjet = $pdo->prepare(
        "INSERT INTO projets (nom, client, statut, avancement, date_echeance)
         VALUES (:nom, :client, :statut, :avancement, :echeance)"
    );
    $stmtLien = $pdo->prepare(
        "INSERT INTO projet_employe (projet_id, employe_id, role_projet)
         VALUES (:projet_id, :employe_id, :role)"
    );

    $projetIds = [];
    foreach ($projets as $p) {
        $stmtProjet->execute([
            'nom'        => $p['nom'],
            'client'     => $p['client'],
            'statut'     => $p['statut'],
            'avancement' => $p['avancement'],
            'echeance'   => $p['echeance'],
        ]);
        $id = (int) $pdo->lastInsertId();
        $projetIds[$p['nom']] = $id;

        $stmtLien->execute([
            'projet_id'  => $id,
            'employe_id' => $employeId,
            'role'       => 'Chef de production',
        ]);
    }

    // ---------- Tâches ----------
    $taches = [
        ['projet' => 'Cuvée Ambrée — Lot 24',           'titre' => 'Contrôler le taux de fermentation — cuve 6', 'priorite' => 'haute',   'fait' => 0, 'echeance' => date('Y-m-d')],
        ['projet' => 'Refonte étiquettes IPA',          'titre' => "Valider la maquette de l'étiquette v3",      'priorite' => 'moyenne', 'fait' => 0, 'echeance' => date('Y-m-d', strtotime('+1 day'))],
        ['projet' => 'Audit ligne de mise en bouteille','titre' => 'Relever les températures de stockage',       'priorite' => 'basse',   'fait' => 0, 'echeance' => '2026-07-12'],
        ['projet' => 'Cuvée Hiver — Prototype',         'titre' => 'Transmettre le rapport de dégustation',      'priorite' => 'haute',   'fait' => 1, 'echeance' => date('Y-m-d', strtotime('-1 day'))],
        ['projet' => 'Audit ligne de mise en bouteille','titre' => "Nettoyer et calibrer la ligne d'embouteillage",'priorite' => 'moyenne','fait' => 0, 'echeance' => '2026-07-15'],
    ];

    $stmtTache = $pdo->prepare(
        "INSERT INTO taches (projet_id, employe_id, titre, priorite, fait, date_echeance)
         VALUES (:projet_id, :employe_id, :titre, :priorite, :fait, :echeance)"
    );

    foreach ($taches as $t) {
        $stmtTache->execute([
            'projet_id'  => $projetIds[$t['projet']],
            'employe_id' => $employeId,
            'titre'      => $t['titre'],
            'priorite'   => $t['priorite'],
            'fait'       => $t['fait'],
            'echeance'   => $t['echeance'],
        ]);
    }

    $pdo->commit();

    echo "Données d'exemple insérées avec succès.\n";
    echo "Connexion de test : camille.doumbia@brasserie.local / motdepasse123\n";

} catch (Exception $e) {
    $pdo->rollBack();
    echo 'Erreur pendant le seed : ' . $e->getMessage();
}

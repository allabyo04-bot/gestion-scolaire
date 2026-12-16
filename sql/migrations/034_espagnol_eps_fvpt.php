<?php
// =====================================================================
//  034 — Réponses du Secrétariat général (16/12/2026)
//   • L'Espagnol s'enseigne dès la 6e : ajouté en 6e et 5e (Champagnat et Mgr Marcel AGBOTON),
//     coefficient 1 provisoire, à confirmer dans Paramètres.
//   • Pas d'EPS ce trimestre à SOMO II ; à Champagnat, pas d'EPS en 5e, 4e, 1ère A2 et 1ère D.
//   • 1ère A2 de Champagnat : pas de professeur d'Espagnol.
//  Les matières sont désactivées, jamais supprimées : on peut les réactiver dans Paramètres.
// =====================================================================
$annee = ligne("SELECT id FROM annees_scolaires WHERE libelle = '2026-2027'");
if (!$annee) return;
$matiere = fn($code) => ligne('SELECT id FROM matieres WHERE code = ?', [$code]);
$classe = fn($ecole, $nom) => ligne('SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id WHERE e.code = ? AND c.annee_id = ? AND c.nom = ?', [$ecole, $annee['id'], $nom]);

// 1) Espagnol en 6e et 5e
$esp = $matiere('ESPAGNOL'); $ajouts = 0;
foreach (['KANDI', 'AGBOTON'] as $ecole) {
  foreach (['6e', '5e'] as $nom) {
    $c = $classe($ecole, $nom);
    if (!$c || !$esp) continue;
    $cm = ligne('SELECT id FROM classe_matieres WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $esp['id']]);
    if ($cm) { requete('UPDATE classe_matieres SET actif = 1 WHERE id = ?', [$cm['id']]); continue; }
    $ordre = (int)(ligne('SELECT MAX(ordre_affichage) AS m FROM classe_matieres WHERE classe_id = ?', [$c['id']])['m'] ?? 0) + 1;
    requete("INSERT INTO classe_matieres (classe_id, matiere_id, coefficient, coef_a_confirmer, groupe_bulletin, ordre_affichage) VALUES (?, ?, 1, 1, 'Lettres', ?)",
            [$c['id'], $esp['id'], $ordre]);
    $ajouts++;
  }
}

// 2) Désactivations
$off = 0;
$desactiver = function ($ecole, $nom, $code) use ($classe, $matiere, &$off) {
  $c = $classe($ecole, $nom); $m = $matiere($code);
  if (!$c || !$m) return;
  requete('UPDATE classe_matieres SET actif = 0 WHERE classe_id = ? AND matiere_id = ? AND actif = 1', [$c['id'], $m['id']]);
  $off += 1;
};
foreach (['5e', '4e', '1ère A2', '1ère D'] as $nom) $desactiver('KANDI', $nom, 'EPS');
$desactiver('KANDI', '1ère A2', 'ESPAGNOL');
foreach (lignes("SELECT c.nom FROM classes c JOIN ecoles e ON e.id = c.ecole_id WHERE e.code = 'SOMO2' AND c.annee_id = ?", [$annee['id']]) as $c) {
  $desactiver('SOMO2', $c['nom'], 'EPS');
}
info("  Espagnol ajouté dans $ajouts classe(s) de 6e/5e ; $off matière(s) vérifiée(s) pour désactivation (EPS, Espagnol).");

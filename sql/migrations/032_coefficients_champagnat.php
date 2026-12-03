<?php
// =====================================================================
//  032 — Coefficients du Lycée Champagnat (fiche du Secrétariat général, 03/12/2026)
//  Met à jour les coefficients et ajoute les matières manquantes (EPS, Espagnol, SVT).
//  Les cases vides de la fiche (Français, Communication écrite) ne sont pas touchées.
//  Aucune matière n'est retirée.
// =====================================================================
$groupes = ['EPS' => 'Autres', 'ESPAGNOL' => 'Lettres', 'SVT' => 'Sciences'];
$tous = function ($ang, $hg, $esp, $philo, $svt, $pct, $maths) {
  return array_filter(['ANGLAIS' => $ang, 'HISTGEO' => $hg, 'ESPAGNOL' => $esp, 'PHILO' => $philo,
    'SVT' => $svt, 'PCT' => $pct, 'MATHS' => $maths, 'EPS' => 1, 'CONDUITE' => 1]);
};
$coefs = [
  '6e'      => $tous(1, 1, 0, 0, 1, 1, 1) + ['LECTURE' => 1],
  '5e'      => $tous(1, 1, 0, 0, 1, 1, 1),
  '4e'      => $tous(2, 2, 2, 0, 2, 2, 3),
  '3e'      => $tous(2, 2, 2, 0, 2, 2, 3),
  '2nde A2' => $tous(2, 3, 2, 2, 1, 0, 1),
  '2nde D'  => $tous(1, 2, 2, 2, 3, 3, 3),
  '2nde C'  => $tous(1, 2, 2, 2, 3, 3, 3),
  '1ère A2' => $tous(4, 3, 2, 3, 2, 0, 2),
  '1ère D'  => $tous(2, 2, 0, 2, 5, 4, 4),
  'Tle A2'  => $tous(4, 3, 0, 3, 2, 0, 2),
  'Tle D'   => $tous(2, 2, 0, 2, 5, 4, 4),
];
$maj = 0; $ajouts = 0;
foreach ($coefs as $classe => $liste) {
  $c = ligne("SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id JOIN annees_scolaires a ON a.id = c.annee_id
              WHERE e.code = 'KANDI' AND a.libelle = '2026-2027' AND c.nom = ?", [$classe]);
  if (!$c) { info("  Classe $classe introuvable."); continue; }
  foreach ($liste as $code => $coef) {
    $m = ligne('SELECT id FROM matieres WHERE code = ?', [$code]);
    if (!$m) continue;
    $cm = ligne('SELECT id FROM classe_matieres WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $m['id']]);
    if ($cm) {
      requete('UPDATE classe_matieres SET coefficient = ?, coef_a_confirmer = 0, actif = 1 WHERE id = ?', [$coef, $cm['id']]);
      $maj++;
    } else {
      $ordre = (int)(ligne('SELECT MAX(ordre_affichage) AS m FROM classe_matieres WHERE classe_id = ?', [$c['id']])['m'] ?? 0) + 1;
      requete('INSERT INTO classe_matieres (classe_id, matiere_id, coefficient, coef_a_confirmer, groupe_bulletin, ordre_affichage)
               VALUES (?,?,?,0,?,?)', [$c['id'], $m['id'], $coef, $groupes[$code] ?? null, $ordre]);
      $ajouts++;
    }
  }
}
info("  Champagnat : $maj coefficient(s) mis à jour, $ajouts matière(s) ajoutée(s).");

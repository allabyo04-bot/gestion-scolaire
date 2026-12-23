<?php
// =====================================================================
//  036 — CPEG SOMO (Parakou) : coefficients des fiches du 1er trimestre 2026-2027
//   • 1ère A et Tle A : coefficients du tableau officiel (série A).
//   • 3e et 4e : Communication écrite et Lecture à 2.
//   • Pas d'EPS ce trimestre de la 4e à la Tle ; pas d'Espagnol en 1ère D.
//  Les matières sont désactivées, jamais supprimées : on peut les réactiver dans Paramètres.
// =====================================================================
$annee = ligne("SELECT id FROM annees_scolaires WHERE libelle = '2026-2027'");
if (!$annee) return;
$classe = fn($nom) => ligne("SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id WHERE e.code = 'SOMO' AND c.annee_id = ? AND c.nom = ?", [$annee['id'], $nom]);
$matiere = fn($code) => ligne('SELECT id FROM matieres WHERE code = ?', [$code]);

$coefs = [
  '1ère A' => ['FRANCAIS' => 4, 'HISTGEO' => 5, 'ANGLAIS' => 3, 'PHILO' => 3, 'ESPAGNOL' => 3, 'SVT' => 2, 'MATHS' => 2],
  'Tle A'  => ['FRANCAIS' => 4, 'HISTGEO' => 5, 'ANGLAIS' => 2, 'PHILO' => 3, 'SVT' => 2, 'MATHS' => 2],
  '3e'     => ['COMECRITE' => 2, 'LECTURE' => 2],
  '4e'     => ['COMECRITE' => 2, 'LECTURE' => 2],
];
$maj = 0;
foreach ($coefs as $nom => $liste) {
  $c = $classe($nom);
  if (!$c) continue;
  foreach ($liste as $code => $coef) {
    $m = $matiere($code);
    if ($m) { requete('UPDATE classe_matieres SET coefficient = ?, coef_a_confirmer = 0 WHERE classe_id = ? AND matiere_id = ?', [$coef, $c['id'], $m['id']]); $maj++; }
  }
}

$off = 0;
$desactiver = function ($nom, $code) use ($classe, $matiere, &$off) {
  $c = $classe($nom); $m = $matiere($code);
  if ($c && $m) { requete('UPDATE classe_matieres SET actif = 0 WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $m['id']]); $off++; }
};
foreach (['4e', '3e', '2nde A', '2nde D', '1ère A', '1ère D', 'Tle A', 'Tle D'] as $nom) $desactiver($nom, 'EPS');
$desactiver('1ère D', 'ESPAGNOL');
info("  SOMO : $maj coefficient(s) alignés sur les fiches ; $off matière(s) désactivée(s) (EPS de la 4e à la Tle, Espagnol en 1ère D).");

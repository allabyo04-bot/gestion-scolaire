<?php
// =====================================================================
//  033 — Lycée Champagnat : alignement sur le tableau officiel des
//  crédits horaires et coefficients (envoyé par le Secrétariat général, 15/12/2026).
//  Corrige les points où la fiche du 03/12 (migration 032) s'en écartait :
//    2nde A2       : Anglais 3, Histoire-Géo 2
//    2nde C et D   : Anglais 2, Histoire-Géo 1, pas de 2e langue (Espagnol désactivé)
//    1ère A2, Tle A2 : Anglais 3, Histoire-Géo 5
// =====================================================================
$coefs = [
  '2nde A2' => ['ANGLAIS' => 3, 'HISTGEO' => 2],
  '2nde C'  => ['ANGLAIS' => 2, 'HISTGEO' => 1],
  '2nde D'  => ['ANGLAIS' => 2, 'HISTGEO' => 1],
  '1ère A2' => ['ANGLAIS' => 3, 'HISTGEO' => 5],
  'Tle A2'  => ['ANGLAIS' => 3, 'HISTGEO' => 5],
];
$classe = function ($nom) {
  return ligne("SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id JOIN annees_scolaires a ON a.id = c.annee_id
                WHERE e.code = 'KANDI' AND a.libelle = '2026-2027' AND c.nom = ?", [$nom]);
};
$maj = 0;
foreach ($coefs as $nom => $liste) {
  $c = $classe($nom);
  if (!$c) { info("  Classe $nom introuvable."); continue; }
  foreach ($liste as $code => $coef) {
    $m = ligne('SELECT id FROM matieres WHERE code = ?', [$code]);
    if (!$m) continue;
    requete('UPDATE classe_matieres SET coefficient = ?, coef_a_confirmer = 0 WHERE classe_id = ? AND matiere_id = ?', [$coef, $c['id'], $m['id']]);
    $maj++;
  }
}
// Pas de 2e langue en 2nde C et 2nde D (série scientifique) : la matière est désactivée, pas supprimée.
$esp = ligne("SELECT id FROM matieres WHERE code = 'ESPAGNOL'");
$off = 0;
foreach (['2nde C', '2nde D'] as $nom) {
  $c = $classe($nom);
  if ($c && $esp) {
    requete('UPDATE classe_matieres SET actif = 0 WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $esp['id']]);
    $off++;
  }
}
info("  Champagnat : $maj coefficient(s) alignés sur le tableau officiel, Espagnol retiré de $off classe(s).");

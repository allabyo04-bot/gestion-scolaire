<?php
// =====================================================================
//  035 — Réponses du Secrétariat général (23/12/2026)
//   • CPET GALINDO : coefficients des fiches de notes.
//       2nde F3 : Maths 3, Électrotechnique 3 ; pas d'Hygiène en 2nde (désactivée).
//       1ère F3 : PCT 4, Français 3, Schéma d'automatisme 2, Hygiène 1.
//     Les autres coefficients F3 sont confirmés tels quels.
//   • Espagnol en 6e et 5e (Champagnat, Mgr Marcel AGBOTON) : coefficient 1 confirmé.
//   • Mgr Marcel AGBOTON : pas d'EPS pour le moment (désactivée, réactivable dans Paramètres).
// =====================================================================
$annee = ligne("SELECT id FROM annees_scolaires WHERE libelle = '2026-2027'");
if (!$annee) return;
$classe = fn($ecole, $nom) => ligne('SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id WHERE e.code = ? AND c.annee_id = ? AND c.nom = ?', [$ecole, $annee['id'], $nom]);
$matiere = fn($code) => ligne('SELECT id FROM matieres WHERE code = ?', [$code]);

// 1) GALINDO : coefficients des fiches, tous confirmés
$maj = 0;
foreach (['2nde F3' => ['MATHS' => 3, 'ELECTROTECH' => 3], '1ère F3' => ['PCT' => 4, 'FRANCAIS' => 3, 'SCHEMA' => 2, 'HYGIENE' => 1]] as $nom => $coefs) {
  $c = $classe('GALINDO', $nom);
  if (!$c) continue;
  foreach ($coefs as $code => $coef) {
    $m = $matiere($code);
    if ($m) { requete('UPDATE classe_matieres SET coefficient = ?, coef_a_confirmer = 0 WHERE classe_id = ? AND matiere_id = ?', [$coef, $c['id'], $m['id']]); $maj++; }
  }
  requete('UPDATE classe_matieres SET coef_a_confirmer = 0 WHERE classe_id = ?', [$c['id']]);
}
$c = $classe('GALINDO', '2nde F3'); $h = $matiere('HYGIENE');
if ($c && $h) requete('UPDATE classe_matieres SET actif = 0 WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $h['id']]);

// 2) Espagnol 6e/5e : coefficient 1 confirmé
$esp = $matiere('ESPAGNOL');
foreach (['KANDI', 'AGBOTON'] as $ecole)
  foreach (['6e', '5e'] as $nom) {
    $c = $classe($ecole, $nom);
    if ($c && $esp) requete('UPDATE classe_matieres SET coefficient = 1, coef_a_confirmer = 0 WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $esp['id']]);
  }

// 3) AGBOTON : pas d'EPS pour le moment
$eps = $matiere('EPS');
if ($eps)
  foreach (lignes("SELECT c.id FROM classes c JOIN ecoles e ON e.id = c.ecole_id WHERE e.code = 'AGBOTON' AND c.annee_id = ?", [$annee['id']]) as $c)
    requete('UPDATE classe_matieres SET actif = 0 WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $eps['id']]);

info("  GALINDO : $maj coefficient(s) alignés sur les fiches, Hygiène retirée en 2nde F3 ; Espagnol 6e/5e confirmé ; EPS retirée à AGBOTON.");

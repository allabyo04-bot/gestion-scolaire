<?php
// =====================================================================
//  037 — CSP SOMO (Parakou), école primaire du Réseau FVPT ouverte en 2026-2027
//  Maternelle 1, Maternelle 2, CI à CM2 ; 3 trimestres ; entête et logo des Écoles FVPT ;
//  les 9 matières du primaire (coefficient 1) et les règles du primaire par défaut.
//  Les élèves ne sont PAS créés ici (données personnelles) : ils sont ajoutés par SQL en base.
// =====================================================================
$annee = ligne("SELECT id FROM annees_scolaires WHERE libelle = '2026-2027'");
$groupe = ligne("SELECT id, logo FROM groupes WHERE code = 'FVPT'");
if (!$annee || !$groupe) { info('  Année 2026-2027 ou groupe FVPT introuvable : rien à faire.'); return; }

$CLASSES = ['MAT1' => 'Maternelle 1', 'MAT2' => 'Maternelle 2', 'CI' => 'CI', 'CP' => 'CP',
            'CE1' => 'CE1', 'CE2' => 'CE2', 'CM1' => 'CM1', 'CM2' => 'CM2'];
$DATES = [1 => ['2026-09-14', '2026-12-18'], 2 => ['2027-01-04', '2027-03-26'], 3 => ['2027-04-12', '2027-07-16']];
$niveaux = array_column(lignes('SELECT id, code FROM niveaux'), 'id', 'code');

$e = ligne("SELECT id FROM ecoles WHERE code = 'CSPSOMO'");
if (!$e) {
  requete('INSERT INTO ecoles (groupe_id, code, nom_officiel, ville, entete_ligne1, entete_ligne2, entete_ligne3, site_web, titre_signataire)
           VALUES (?,?,?,?,?,?,?,?,?)',
          [$groupe['id'], 'CSPSOMO', 'CSP SOMO', 'Parakou', 'Ministère des Enseignements maternel et primaire',
           'Fondation Vie Pour Tous, Vida para todos', 'Direction nationale des écoles FVPT', 'www.fondation-viepourtous.org', 'Le Directeur']);
  $e = ['id' => (int)bd()->lastInsertId()];
}
$eid = (int)$e['id'];

if (!ligne('SELECT id FROM periodes WHERE ecole_id = ? AND annee_id = ?', [$eid, $annee['id']])) {
  requete("INSERT IGNORE INTO parametres_annee (ecole_id, annee_id, type_periode) VALUES (?, ?, 'TRIMESTRE')", [$eid, $annee['id']]);
  foreach (['1er trimestre', '2e trimestre', '3e trimestre'] as $i => $lib)
    requete('INSERT INTO periodes (ecole_id, annee_id, numero, libelle, date_debut, date_fin) VALUES (?,?,?,?,?,?)',
            [$eid, $annee['id'], $i + 1, $lib, $DATES[$i + 1][0], $DATES[$i + 1][1]]);
}
if (!ligne('SELECT id FROM config_evaluation_defaut WHERE ecole_id = ? AND niveau_id IS NULL', [$eid]))
  requete('INSERT INTO config_evaluation_defaut (ecole_id, niveau_id, nb_interros, nb_devoirs) VALUES (?, NULL, 3, 2)', [$eid]);
if (!ligne('SELECT ecole_id FROM parametres_bulletin WHERE ecole_id = ?', [$eid]))
  requete("INSERT INTO parametres_bulletin (ecole_id, appreciations, seuil_felicitations, seuil_encouragements, seuil_tableau, titre_signataire, note_bas)
           VALUES (?, '[[18,\"Excellent\"],[16,\"Très bien\"],[14,\"Bien\"],[12,\"Assez bien\"],[10,\"Passable\"],[8,\"Médiocre\"],[0,\"Insuffisant\"]]', 16, 14, 12, 'Le Directeur',
           'NB : Conservez précieusement ce bulletin. Il ne sera délivré aucun duplicata.')", [$eid]);
if ($groupe['logo'] && !ligne("SELECT id FROM ecole_images WHERE ecole_id = ? AND type = 'LOGO'", [$eid]))
  requete("INSERT INTO ecole_images (ecole_id, type, donnees) VALUES (?, 'LOGO', ?)", [$eid, $groupe['logo']]);

$nc = 0;
foreach ($CLASSES as $niv => $nomClasse)
  if (!ligne('SELECT id FROM classes WHERE ecole_id = ? AND annee_id = ? AND nom = ?', [$eid, $annee['id'], $nomClasse])) {
    requete('INSERT INTO classes (ecole_id, annee_id, niveau_id, nom) VALUES (?,?,?,?)', [$eid, $annee['id'], $niveaux[$niv], $nomClasse]);
    $nc++;
  }

// Les 9 matières du primaire (créées par la migration 026), coefficient 1
$CODES = ['DICTEE', 'MATHS', 'EXPECR', 'COMPECR', 'EST', 'ES', 'EAORAL', 'EADESSIN', 'EPS'];
$nm = 0;
foreach (lignes("SELECT c.id FROM classes c JOIN niveaux nv ON nv.id = c.niveau_id WHERE c.ecole_id = ? AND nv.cycle = 'PRIMAIRE'", [$eid]) as $c)
  foreach ($CODES as $rang => $code) {
    $m = ligne('SELECT id FROM matieres WHERE code = ?', [$code]);
    if ($m && !ligne('SELECT id FROM classe_matieres WHERE classe_id = ? AND matiere_id = ?', [$c['id'], $m['id']])) {
      requete('INSERT INTO classe_matieres (classe_id, matiere_id, coefficient, ordre_affichage) VALUES (?,?,1,?)', [$c['id'], $m['id'], $rang + 1]);
      $nm++;
    }
  }
requete('INSERT IGNORE INTO parametres_primaire (ecole_id) VALUES (?)', [$eid]);

info("  CSP SOMO (Parakou) : $nc classe(s), $nm matière(s) de classe.");

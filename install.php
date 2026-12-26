<?php
/**
 * Installateur Ovix — à ouvrir une fois dans le navigateur : https://votre-api/install.php
 * Crée les tables, un compte Super Admin et une ferme de démonstration.
 * SUPPRIMEZ ce fichier après l'installation.
 */
define('OVIX', 1);
require __DIR__ . '/app/core/App.php';
use App\Core\{App, Db};
App::boot();
header('Content-Type: text/html; charset=utf-8');
echo "<!doctype html><meta charset=utf-8><title>Installation Ovix</title>
<style>body{font-family:system-ui;max-width:640px;margin:40px auto;padding:0 20px;color:#14241c}
.ok{color:#12936c}.err{color:#c0392b}h1{color:#12936c}code{background:#eef5f1;padding:2px 6px;border-radius:6px}</style>
<h1>🐣 Installation Ovix</h1>";

function step($label, $fn){ echo "<p>$label… "; try { $fn(); echo "<b class=ok>OK</b></p>"; } catch (\Throwable $e){ echo "<b class=err>ÉCHEC</b><br><small>".htmlspecialchars($e->getMessage())."</small></p>"; } }

step("Connexion à la base de données", function(){ Db::pdo(); });

step("Création des tables", function(){
  $sql = file_get_contents(__DIR__.'/database.sql');
  foreach (array_filter(array_map('trim', explode(';', $sql))) as $q) if ($q) Db::pdo()->exec($q);
});

$superEmail = 'super@ovix.bj'; $superPass = 'Ovix2026!'; // ⚠ à changer après connexion
step("Compte Super Admin ($superEmail)", function() use ($superEmail,$superPass){
  if (!Db::val("SELECT id FROM users WHERE email=?", [$superEmail]))
    Db::insert("INSERT INTO users (nom,email,pass_hash,role) VALUES (?,?,?,?)",
      ['Dr SONON',$superEmail,password_hash($superPass,PASSWORD_DEFAULT),'super_admin']);
});

step("Ferme de démonstration + compte gérant (gerant@ovix.bj)", function(){
  $trial = (int)App::config('app')['trial_days'];
  $fid = Db::val("SELECT id FROM fermes WHERE nom=?", ['Ferme Démo']);
  if (!$fid) $fid = Db::insert("INSERT INTO fermes (nom,lieu,poules,subscription_end) VALUES (?,?,?, DATE_ADD(CURDATE(), INTERVAL ? DAY))",
    ['Ferme Démo','Cotonou',500,$trial]);
  if (!Db::val("SELECT id FROM users WHERE email=?", ['gerant@ovix.bj']))
    Db::insert("INSERT INTO users (nom,email,pass_hash,role,ferme_id) VALUES (?,?,?,?,?)",
      ['Gérant Démo','gerant@ovix.bj',password_hash('Gerant2026!',PASSWORD_DEFAULT),'admin',$fid]);
  // quelques stocks de base
  if (!Db::val("SELECT id FROM stocks WHERE ferme_id=?", [$fid])) {
    Db::insert("INSERT INTO stocks (ferme_id,nom,quantite,unite,seuil,categorie) VALUES (?,?,?,?,?,?)",[$fid,'Maïs',120,'kg',50,'aliment']);
    Db::insert("INSERT INTO stocks (ferme_id,nom,quantite,unite,seuil,categorie) VALUES (?,?,?,?,?,?)",[$fid,'Provende ponte',30,'kg',40,'aliment']);
    Db::insert("INSERT INTO stocks (ferme_id,nom,quantite,unite,seuil,categorie) VALUES (?,?,?,?,?,?)",[$fid,'Vitamines',8,'L',5,'vitamine']);
  }
});

echo "<hr><h3>✅ Terminé</h3>
<p>Comptes créés :</p>
<ul>
<li>Super Admin : <code>$superEmail</code> / <code>$superPass</code></li>
<li>Gérant (démo) : <code>gerant@ovix.bj</code> / <code>Gerant2026!</code></li>
</ul>
<p class=err><b>Important :</b> changez ces mots de passe, puis <b>supprimez <code>install.php</code></b> du serveur.</p>";

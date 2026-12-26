<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub, App};
class FermesController {
  // GET /fermes — les fermes que je gère (créées par moi), + ma ferme active
  public function getIndex($id = null): void {
    $u = Auth::requireAdmin();
    $rows = Db::all("SELECT id,nom,lieu,poules,subscription_end FROM fermes WHERE owner_id=? OR id=? ORDER BY id",
      [(int)$u['id'], (int)($u['ferme_id'] ?? 0)]);
    Http::json([
      'active' => $u['ferme_id'] ? (int)$u['ferme_id'] : null,
      'items' => array_map(fn($f)=>[
        'id'=>(int)$f['id'],'nom'=>$f['nom'],'lieu'=>$f['lieu'],'poules'=>(int)$f['poules'],
        'subEnd'=>$f['subscription_end'],'daysLeft'=>Sub::daysLeft((int)$f['id']),
        'active'=>(int)$f['id'] === (int)($u['ferme_id'] ?? 0),
      ], $rows),
    ]);
  }
  // POST /fermes/create { nom, lieu?, poules? } — l'admin crée une nouvelle ferme (essai 14 j)
  public function postCreate($id = null): void {
    $u = Auth::requireAdmin();
    $b = Http::body();
    $nom = trim($b['nom'] ?? '');
    if (!$nom) Http::error('Nom de la ferme requis');
    $trial = (int)App::config('app')['trial_days'];
    $fid = Db::insert("INSERT INTO fermes (nom,lieu,poules,owner_id,subscription_end) VALUES (?,?,?,?, DATE_ADD(CURDATE(), INTERVAL ? DAY))",
      [$nom, $b['lieu'] ?? null, (int)($b['poules'] ?? 0), (int)$u['id'], $trial]);
    Db::insert("INSERT INTO notifications (ferme_id,message,type) VALUES (?,?,?)",
      [$fid, "Nouvelle ferme « $nom » créée. Essai gratuit de $trial jours.", 'success']);
    Http::json(['ok'=>true,'id'=>$fid,'essaiJours'=>$trial]);
  }
  // POST /fermes/switch { fermeId } — bascule ma ferme active (parmi celles que je possède)
  public function postSwitch($id = null): void {
    $u = Auth::requireAdmin();
    $b = Http::body();
    $fid = (int)($b['fermeId'] ?? 0);
    $owned = Db::val("SELECT id FROM fermes WHERE id=? AND (owner_id=? OR id=?)",
      [$fid, (int)$u['id'], (int)($u['ferme_id'] ?? 0)]);
    if (!$owned) Http::error('Ferme introuvable ou non autorisée', 403);
    Db::q("UPDATE users SET ferme_id=? WHERE id=?", [$fid, (int)$u['id']]);
    $f = Db::one("SELECT nom, subscription_end FROM fermes WHERE id=?", [$fid]);
    Http::json(['ok'=>true,'fermeId'=>$fid,'fermeNom'=>$f['nom'],'subEnd'=>$f['subscription_end'],'daysLeft'=>Sub::daysLeft($fid)]);
  }
}

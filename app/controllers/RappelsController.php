<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class RappelsController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT * FROM rappels WHERE ferme_id=? ORDER BY heure", [$f]);
    Http::json(['items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'nom'=>$r['nom'],'heure'=>substr($r['heure'],0,5),
      'type'=>$r['type'],'jours'=>json_decode($r['jours']??'[]',true)?:[],'actif'=>(bool)$r['actif']], $items)]);
  }
  public function postCreate($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body();
    if (!trim($b['nom']??'')) Http::error('Description requise');
    $nid = Db::insert("INSERT INTO rappels (ferme_id,nom,heure,type,jours,actif) VALUES (?,?,?,?,?,1)",
      [$f, trim($b['nom']), ($b['heure']??'08:00').':00', $b['type']??'aliment', json_encode($b['jours']??[])]);
    Http::json(['id'=>$nid,'ok'=>true]);
  }
  public function postToggle($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    Db::q("UPDATE rappels SET actif = 1-actif WHERE id=? AND ferme_id=?", [(int)($id ?? Http::body()['id'] ?? 0),$f]);
    Http::json(['ok'=>true]);
  }
  public function deleteItem($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    Db::q("DELETE FROM rappels WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    Http::json(['ok'=>true]);
  }
}

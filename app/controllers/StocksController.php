<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class StocksController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT * FROM stocks WHERE ferme_id=? ORDER BY (quantite<=seuil) DESC, nom", [$f]);
    Http::json(['items'=>array_map(fn($r)=>[
      'id'=>(int)$r['id'],'nom'=>$r['nom'],'quantite'=>(float)$r['quantite'],'unite'=>$r['unite'],
      'seuil'=>(float)$r['seuil'],'categorie'=>$r['categorie'],'alerte'=>(float)$r['quantite']<=(float)$r['seuil'],
    ], $items)]);
  }
  public function postCreate($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body();
    if (!trim($b['nom'] ?? '')) Http::error('Nom requis');
    $nid = Db::insert("INSERT INTO stocks (ferme_id,nom,quantite,unite,seuil,categorie) VALUES (?,?,?,?,?,?)",
      [$f, trim($b['nom']), (float)($b['quantite']??0), $b['unite']??'kg', (float)($b['seuil']??0), $b['categorie']??'aliment']);
    Http::json(['id'=>$nid,'ok'=>true]);
  }
  // POST /stocks/retrait { id, quantite } -> décrémente + notifie toute la ferme
  public function postRetrait($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body(); $sid=(int)($b['id']??0); $q=(float)($b['quantite']??0);
    if ($sid<=0 || $q<=0) Http::error('Données invalides');
    $s = Db::one("SELECT * FROM stocks WHERE id=? AND ferme_id=?", [$sid,$f]);
    if (!$s) Http::error('Article introuvable',404);
    if ($q > (float)$s['quantite']) Http::error('Quantité supérieure au stock');
    $reste = (float)$s['quantite'] - $q;
    Db::q("UPDATE stocks SET quantite=? WHERE id=?", [$reste,$sid]);
    $msg = "Retrait de ".rtrim(rtrim(number_format($q,2,'.',''),'0'),'.')." {$s['unite']} de « {$s['nom']} » par {$u['nom']}. Reste ".rtrim(rtrim(number_format($reste,2,'.',''),'0'),'.')." {$s['unite']}.";
    $type = $reste <= (float)$s['seuil'] ? 'stock' : 'info';
    Db::insert("INSERT INTO notifications (ferme_id,message,type,created_by) VALUES (?,?,?,?)", [$f,$msg,$type,(int)$u['id']]);
    if ($reste <= (float)$s['seuil'])
      Db::insert("INSERT INTO notifications (ferme_id,message,type,created_by) VALUES (?,?,?,?)",
        [$f, "⚠ Seuil atteint pour « {$s['nom']} » ({$reste} {$s['unite']}). Pensez à réapprovisionner.", 'stock', (int)$u['id']]);
    Http::json(['ok'=>true,'reste'=>$reste,'alerte'=>$reste<=(float)$s['seuil']]);
  }
  public function deleteItem($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    Db::q("DELETE FROM stocks WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    Http::json(['ok'=>true]);
  }
}

<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class VentesController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT id, oeufs, montant, date FROM ventes WHERE ferme_id=? ORDER BY date DESC, id DESC LIMIT 60", [$f]);
    Http::json(['items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'oeufs'=>(int)$r['oeufs'],'montant'=>(float)$r['montant'],'date'=>$r['date']],$items)]);
  }
  public function postCreate($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body();
    $oeufs = max(0,(int)($b['oeufs'] ?? 0)); $montant=(float)($b['montant'] ?? 0); $date=$b['date']??date('Y-m-d');
    if ($oeufs<=0) Http::error('Quantité invalide');
    $cumul=(int)Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=?", [$f]);
    $vendus=(int)Db::val("SELECT COALESCE(SUM(oeufs),0) FROM ventes WHERE ferme_id=?", [$f]);
    if ($oeufs > $cumul-$vendus) Http::error('Stock d’œufs insuffisant');
    Db::insert("INSERT INTO ventes (ferme_id,oeufs,montant,date,created_by) VALUES (?,?,?,?,?)",[$f,$oeufs,$montant,$date,(int)$u['id']]);
    if ($montant>0) Db::insert("INSERT INTO finances (ferme_id,type,montant,categorie,date,note) VALUES (?,?,?,?,?,?)",
      [$f,'revenu',$montant,'Vente œufs',$date,"$oeufs œufs vendus"]);
    Db::insert("INSERT INTO notifications (ferme_id,message,type,created_by) VALUES (?,?,?,?)",
      [$f, "Vente de $oeufs œufs enregistrée".($montant>0?" (".number_format($montant,0,','," ")." F)":""), 'success', (int)$u['id']]);
    Http::json(['ok'=>true]);
  }
}

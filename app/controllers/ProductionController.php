<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class ProductionController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT id, oeufs, date, lot, note FROM productions WHERE ferme_id=? ORDER BY date DESC, id DESC LIMIT 60", [$f]);
    $mois = date('Y-m');
    $cumul = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=?", [$f]);
    $vendus = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM ventes WHERE ferme_id=?", [$f]);
    $serie = [];
    for ($i=29;$i>=0;$i--){ $d=date('Y-m-d', strtotime("-$i day"));
      $serie[] = ['date'=>$d,'oeufs'=>(int)Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=? AND date=?", [$f,$d])]; }
    Http::json([
      'items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'oeufs'=>(int)$r['oeufs'],'date'=>$r['date'],'lot'=>$r['lot'],'note'=>$r['note']], $items),
      'totalMois'=>(int)Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=? AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]),
      'cumul'=>$cumul,'enStock'=>$cumul-$vendus,'serie'=>$serie,
    ]);
  }
  public function postCreate($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body();
    $oeufs = max(0,(int)($b['oeufs'] ?? 0)); $date = $b['date'] ?? date('Y-m-d');
    if ($oeufs<=0) Http::error('Nombre d’œufs invalide');
    $nid = Db::insert("INSERT INTO productions (ferme_id,oeufs,date,lot,note,created_by) VALUES (?,?,?,?,?,?)",
      [$f,$oeufs,$date,$b['lot']??null,$b['note']??null,(int)$u['id']]);
    Http::json(['id'=>$nid,'ok'=>true]);
  }
  public function deleteItem($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    Db::q("DELETE FROM productions WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    Http::json(['ok'=>true]);
  }
}

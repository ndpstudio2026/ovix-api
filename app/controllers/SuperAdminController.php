<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub, App};
class SuperAdminController {
  // GET /admin/fermes  -> toutes les fermes + abonnements
  public function getFermes($id = null): void {
    Auth::requireSuper();
    $prix = (int)App::config('app')['sub_price'];
    $rows = Db::all("SELECT f.*, (SELECT nom FROM users u WHERE u.ferme_id=f.id AND u.role='admin' ORDER BY u.id LIMIT 1) gerant
      FROM fermes f ORDER BY f.subscription_end IS NULL, f.subscription_end", []);
    $list=[]; $actives=0;
    foreach ($rows as $r){ $d=Sub::daysLeft((int)$r['id']); if($d>0)$actives++;
      $list[]=['id'=>(int)$r['id'],'nom'=>$r['nom'],'lieu'=>$r['lieu'],'poules'=>(int)$r['poules'],
        'gerant'=>$r['gerant'],'subEnd'=>$r['subscription_end'],'daysLeft'=>$d,'actif'=>$d>0]; }
    Http::json(['items'=>$list,'fermesActives'=>$actives,'fermesExpirees'=>count($list)-$actives,
      'revenuMensuel'=>$actives*$prix,'prix'=>$prix]);
  }
  // GET /admin/stats
  public function getStats($id = null): void {
    Auth::requireSuper();
    Http::json([
      'fermes'=>(int)Db::val("SELECT COUNT(*) FROM fermes"),
      'users'=>(int)Db::val("SELECT COUNT(*) FROM users"),
      'revenuTotal'=>(float)Db::val("SELECT COALESCE(SUM(montant),0) FROM payments WHERE status='approved'"),
    ]);
  }
  // POST /admin/bonus { fermeId, months }  -> offre des mois gratuits
  public function postBonus($id = null): void {
    Auth::requireSuper();
    $b = Http::body(); $f=(int)($b['fermeId']??0); $m=max(1,min(12,(int)($b['months']??1)));
    if (!$f) Http::error('Ferme requise');
    $newEnd = Sub::extend($f, $m);
    Db::insert("INSERT INTO notifications (ferme_id,message,type) VALUES (?,?,?)",
      [$f, "🎁 $m mois offert(s) par Ovix. Abonnement valide jusqu’au $newEnd.", 'success']);
    Http::json(['ok'=>true,'subEnd'=>$newEnd,'daysLeft'=>Sub::daysLeft($f)]);
  }
  // POST /admin/ferme/create { nom, lieu, poules, adminNom, adminEmail, adminPass }
  public function postFerme($id = null): void {
    Auth::requireSuper();
    $b = Http::body();
    if (!trim($b['nom']??'')) Http::error('Nom de la ferme requis');
    $trial = (int)App::config('app')['trial_days'];
    $fid = Db::insert("INSERT INTO fermes (nom,lieu,poules,subscription_end) VALUES (?,?,?, DATE_ADD(CURDATE(), INTERVAL ? DAY))",
      [trim($b['nom']),$b['lieu']??null,(int)($b['poules']??0),$trial]);
    if (!empty($b['adminEmail']) && !empty($b['adminPass'])) {
      $email=strtolower(trim($b['adminEmail']));
      if (!Db::val("SELECT id FROM users WHERE email=?", [$email]))
        Db::insert("INSERT INTO users (nom,email,pass_hash,role,ferme_id) VALUES (?,?,?,?,?)",
          [$b['adminNom']??'Gérant',$email,password_hash($b['adminPass'],PASSWORD_DEFAULT),'admin',$fid]);
    }
    Http::json(['id'=>$fid,'ok'=>true,'essaiJours'=>$trial]);
  }
}

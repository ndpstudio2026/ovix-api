<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class DashboardController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u);
    $f = (int)($u['ferme_id'] ?? 0);
    if (!$f) Http::json(['error'=>'Aucune ferme']);
    $today = date('Y-m-d');
    $mois = date('Y-m');
    $oeufsJour = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=? AND date=?", [$f,$today]);
    $oeufsMois = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=? AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]);
    $cumul    = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=?", [$f]);
    $vendus   = (int) Db::val("SELECT COALESCE(SUM(oeufs),0) FROM ventes WHERE ferme_id=?", [$f]);
    $enStock  = $cumul - $vendus;
    $poules   = (int) Db::val("SELECT poules FROM fermes WHERE id=?", [$f]);
    $taux     = $poules > 0 ? round($oeufsJour / $poules * 100) : 0;
    $rev = (float) Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='revenu' AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]);
    $dep = (float) Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='depense' AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]);
    $alertes = (int) Db::val("SELECT COUNT(*) FROM stocks WHERE ferme_id=? AND quantite <= seuil", [$f]);
    $alertesList = array_map(fn($r)=>['nom'=>$r['nom'],'reste'=>rtrim(rtrim(number_format((float)$r['quantite'],2,'.',''),'0'),'.').' '.$r['unite']],
      Db::all("SELECT nom, quantite, unite FROM stocks WHERE ferme_id=? AND quantite <= seuil ORDER BY quantite LIMIT 5", [$f]));
    // série 7 jours
    $serie = [];
    for ($i=6;$i>=0;$i--){ $d=date('Y-m-d', strtotime("-$i day"));
      $serie[] = ['date'=>$d, 'oeufs'=>(int)Db::val("SELECT COALESCE(SUM(oeufs),0) FROM productions WHERE ferme_id=? AND date=?", [$f,$d])]; }
    $rappel = Db::one("SELECT nom, heure FROM rappels WHERE ferme_id=? AND actif=1 ORDER BY heure LIMIT 1", [$f]);
    Http::json([
      'oeufsJour'=>$oeufsJour,'oeufsMois'=>$oeufsMois,'cumul'=>$cumul,'enStock'=>$enStock,
      'poules'=>$poules,'taux'=>$taux,'solde'=>$rev-$dep,'revenus'=>$rev,'depenses'=>$dep,
      'alertes'=>$alertes,'alertesList'=>$alertesList,'serie'=>$serie,'prochainRappel'=>$rappel,
      'fermeNom'=>Db::val("SELECT nom FROM fermes WHERE id=?", [$f]),
      'daysLeft'=>Sub::daysLeft($f),
    ]);
  }
}

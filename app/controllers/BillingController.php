<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub, App};
use App\Services\FedaPay;
class BillingController {
  // GET /billing  -> état de l'abonnement de MA ferme
  public function getIndex($id = null): void {
    $u = Auth::require(); $f=(int)($u['ferme_id'] ?? 0);
    if (!$f) Http::json(['daysLeft'=>9999]);
    $end = Db::val("SELECT subscription_end FROM fermes WHERE id=?", [$f]);
    Http::json(['subEnd'=>$end,'daysLeft'=>Sub::daysLeft($f),'prix'=>App::config('app')['sub_price']]);
  }
  // POST /billing/checkout  -> crée un paiement FedaPay, renvoie l'URL
  public function postCheckout($id = null): void {
    $u = Auth::requireAdmin(); $f=(int)$u['ferme_id'];
    $prix = (int)App::config('app')['sub_price'];
    $appUrl = App::config('app')['url'];
    $url = FedaPay::checkout($f, $prix, $u['email'], $appUrl.'/abonnement/retour');
    if (!$url) Http::error('Impossible d’initier le paiement FedaPay. Vérifiez la configuration.',502);
    Db::insert("INSERT INTO payments (ferme_id,montant,months,provider,status) VALUES (?,?,?,?,?)",
      [$f,$prix,1,'fedapay','pending']);
    Http::json(['url'=>$url]);
  }
  // POST /billing/webhook  -> appelé par FedaPay quand le paiement est confirmé
  public function postWebhook($id = null): void {
    $payload = Http::body();
    // ⚠ En production : vérifier la signature FedaPay (en-tête X-FEDAPAY-SIGNATURE).
    $entity = $payload['entity'] ?? $payload['data'] ?? [];
    $status = $entity['status'] ?? '';
    $fermeId = (int)($entity['metadata']['ferme_id'] ?? 0);
    if ($status === 'approved' && $fermeId) {
      $newEnd = Sub::extend($fermeId, 1);
      Db::q("UPDATE payments SET status='approved', ref=? WHERE ferme_id=? AND status='pending' ORDER BY id DESC LIMIT 1",
        [(string)($entity['id'] ?? ''), $fermeId]);
      Db::insert("INSERT INTO notifications (ferme_id,message,type) VALUES (?,?,?)",
        [$fermeId, "Abonnement renouvelé ✓ Valide jusqu’au $newEnd.", 'success']);
    }
    http_response_code(200); echo 'OK'; exit;
  }
}

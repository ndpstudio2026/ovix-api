<?php
namespace App\Services;
use App\Core\App;
class FedaPay {
  private static function cfg(){ return App::config('fedapay'); }
  private static function call(string $method, string $path, array $body = []): array {
    $c = self::cfg();
    $ch = curl_init($c['base'].$path);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER=>true, CURLOPT_CUSTOMREQUEST=>$method, CURLOPT_TIMEOUT=>30,
      CURLOPT_POSTFIELDS=> $body ? json_encode($body) : null,
      CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$c['secret'],'Content-Type: application/json'],
    ]);
    $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $data = json_decode($res ?: '[]', true) ?: [];
    return ['code'=>$code,'data'=>$data];
  }
  // crée transaction + renvoie l'URL de paiement hébergée
  public static function checkout(int $fermeId, int $montant, string $email, string $callback): ?string {
    $tx = self::call('POST','/transactions',[
      'description'=>"Abonnement Ovix — ferme #$fermeId",
      'amount'=>$montant, 'currency'=>['iso'=>'XOF'],
      'callback_url'=>$callback, 'customer'=>['email'=>$email],
      'metadata'=>['ferme_id'=>$fermeId],
    ]);
    $txId = $tx['data']['v1/transaction']['id'] ?? ($tx['data']['transaction']['id'] ?? null);
    if (!$txId) return null;
    $tok = self::call('POST',"/transactions/$txId/token",[]);
    return $tok['data']['url'] ?? null;
  }
}

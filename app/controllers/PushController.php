<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth};
class PushController {
  // POST /push/register { token, platform }  -> enregistre le token FCM de l'appareil
  public function postRegister($id = null): void {
    $u = Auth::require();
    $b = Http::body(); $tok = trim($b['token']??'');
    if (!$tok) Http::error('Token requis');
    Db::q("INSERT INTO push_tokens (user_id,token,platform) VALUES (?,?,?)
      ON DUPLICATE KEY UPDATE user_id=VALUES(user_id), platform=VALUES(platform)",
      [(int)$u['id'],$tok,$b['platform']??'android']);
    Http::json(['ok'=>true]);
  }
}

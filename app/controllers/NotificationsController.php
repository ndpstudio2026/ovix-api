<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class NotificationsController {
  public function getIndex($id = null): void {
    $u = Auth::require(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT n.id,n.message,n.type,n.created_at,
      (SELECT COUNT(*) FROM notification_reads r WHERE r.notification_id=n.id AND r.user_id=?) lu
      FROM notifications n WHERE n.ferme_id=? ORDER BY n.id DESC LIMIT 50", [(int)$u['id'],$f]);
    Http::json(['items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'message'=>$r['message'],'type'=>$r['type'],
      'date'=>$r['created_at'],'lu'=>(bool)$r['lu']], $items),
      'nonLus'=>(int)Db::val("SELECT COUNT(*) FROM notifications n WHERE n.ferme_id=? AND NOT EXISTS
        (SELECT 1 FROM notification_reads r WHERE r.notification_id=n.id AND r.user_id=?)", [$f,(int)$u['id']])]);
  }
  public function postLire($id = null): void {
    $u = Auth::require(); $f=(int)$u['ferme_id'];
    Db::q("INSERT IGNORE INTO notification_reads (notification_id,user_id)
      SELECT id,? FROM notifications WHERE ferme_id=?", [(int)$u['id'],$f]);
    Http::json(['ok'=>true]);
  }
}

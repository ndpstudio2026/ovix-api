<?php
namespace App\Core;
class Sub {
  // jours restants pour une ferme
  public static function daysLeft(?int $fermeId): int {
    if (!$fermeId) return 9999; // super admin sans ferme
    $end = Db::val("SELECT subscription_end FROM fermes WHERE id=?", [$fermeId]);
    if (!$end) return 0;
    $end = substr($end, 0, 10); // tolère 'YYYY-MM-DD' ou 'YYYY-MM-DD HH:MM:SS'
    $diff = (strtotime($end . ' 23:59:59') - time()) / 86400;
    return (int) ceil($diff);
  }
  public static function active(?int $fermeId): bool { return self::daysLeft($fermeId) > 0; }
  // bloque l'accès si l'abonnement de la ferme est expiré (sauf super admin)
  public static function guard(array $user): void {
    if ($user['role'] === 'super_admin') return;
    if (!self::active((int)($user['ferme_id'] ?? 0)))
      Http::error('Abonnement expiré. Veuillez renouveler pour accéder à Ovix.', 402);
  }
  public static function extend(int $fermeId, int $months): string {
    // prolonge depuis la fin actuelle si encore active, sinon depuis aujourd'hui
    Db::q("UPDATE fermes SET subscription_end =
      DATE_ADD(GREATEST(COALESCE(subscription_end, CURDATE()), CURDATE()), INTERVAL ? MONTH) WHERE id=?",
      [$months, $fermeId]);
    return (string) Db::val("SELECT subscription_end FROM fermes WHERE id=?", [$fermeId]);
  }
}

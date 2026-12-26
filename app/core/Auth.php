<?php
namespace App\Core;
class Auth {
  private static ?array $user = null;
  public static function issue(int $userId): string {
    $token = bin2hex(random_bytes(32));
    $ttl = (int)(App::config('app')['token_ttl'] ?? 720); // hours
    Db::q("INSERT INTO tokens (user_id, token, expires_at) VALUES (?,?, DATE_ADD(NOW(), INTERVAL ? HOUR))",
      [$userId, $token, $ttl]);
    return $token;
  }
  public static function current(): ?array {
    if (self::$user) return self::$user;
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (!$h && function_exists('getallheaders')) { $hs = getallheaders(); $h = $hs['Authorization'] ?? ''; }
    if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', $h, $m)) return null;
    $row = Db::one("SELECT u.* FROM tokens t JOIN users u ON u.id=t.user_id
      WHERE t.token=? AND t.expires_at > NOW()", [$m[1]]);
    if ($row) { unset($row['pass_hash']); self::$user = $row; }
    return self::$user;
  }
  public static function require(): array {
    $u = self::current();
    if (!$u) Http::error('Non authentifié', 401);
    return $u;
  }
  public static function requireAdmin(): array {
    $u = self::require();
    if (!in_array($u['role'], ['admin','super_admin'], true)) Http::error('Accès réservé à l’administrateur', 403);
    return $u;
  }
  public static function requireSuper(): array {
    $u = self::require();
    if ($u['role'] !== 'super_admin') Http::error('Accès réservé au super administrateur', 403);
    return $u;
  }
  public static function logout(): void {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) { $hs = getallheaders(); $h = $hs['Authorization'] ?? ''; }
    if (preg_match('/Bearer\s+([a-f0-9]{64})/i', $h, $m)) Db::q("DELETE FROM tokens WHERE token=?", [$m[1]]);
  }
}

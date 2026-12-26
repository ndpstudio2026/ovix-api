<?php
namespace App\Core;
use PDO;
class Db {
  private static ?PDO $pdo = null;
  public static function pdo(): PDO {
    if (self::$pdo) return self::$pdo;
    $c = App::config('db');
    if (!empty($c['dsn'])) { // ex: sqlite (tests) ou DSN personnalisé
      self::$pdo = new PDO($c['dsn'], $c['user'] ?? null, $c['pass'] ?? null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      ]);
      return self::$pdo;
    }
    $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
    self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return self::$pdo;
  }
  /** @var callable|null point d'extension pour tests (réécriture SQL) ; null = aucun effet en prod */
  public static $rewrite = null;
  public static function q(string $sql, array $p = []) {
    if (self::$rewrite) $sql = (self::$rewrite)($sql);
    $st = self::pdo()->prepare($sql); $st->execute($p); return $st;
  }
  public static function all(string $sql, array $p = []): array { return self::q($sql,$p)->fetchAll(); }
  public static function one(string $sql, array $p = []) { $r = self::q($sql,$p)->fetch(); return $r ?: null; }
  public static function val(string $sql, array $p = []) { $v = self::q($sql,$p)->fetchColumn(); return $v === false ? null : $v; }
  public static function insert(string $sql, array $p = []): int { self::q($sql,$p); return (int) self::pdo()->lastInsertId(); }
}

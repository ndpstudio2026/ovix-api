<?php
namespace App\Core;
class Http {
  public static function cors(): void {
    $origin = App::config('app')['allowed_origin'] ?? '*';
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 86400');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
  }
  public static function body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST ?: [];
    $j = json_decode($raw, true);
    return is_array($j) ? $j : [];
  }
  public static function json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
  }
  public static function error(string $msg, int $code = 400): void { self::json(['error'=>$msg], $code); }
}

<?php
namespace App\Core;
class Router {
  public static function dispatch(): void {
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
    // enlève le préfixe éventuel du dossier (ex: /api)
    $path = preg_replace('#^.*?/api#', '', $uri);
    $path = '/' . trim($path, '/');
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $seg = $path === '/' ? [] : explode('/', trim($path, '/'));
    $r = $seg[0] ?? '';
    $a = $seg[1] ?? '';
    $id = $seg[2] ?? null;

    $routes = [
      'auth'          => \App\Controllers\AuthController::class,
      'dashboard'     => \App\Controllers\DashboardController::class,
      'production'    => \App\Controllers\ProductionController::class,
      'ventes'        => \App\Controllers\VentesController::class,
      'fermes'        => \App\Controllers\FermesController::class,
      'stocks'        => \App\Controllers\StocksController::class,
      'finances'      => \App\Controllers\FinancesController::class,
      'rappels'       => \App\Controllers\RappelsController::class,
      'equipe'        => \App\Controllers\EquipeController::class,
      'notifications' => \App\Controllers\NotificationsController::class,
      'billing'       => \App\Controllers\BillingController::class,
      'admin'         => \App\Controllers\SuperAdminController::class,
      'push'          => \App\Controllers\PushController::class,
    ];
    if ($r === '' || $r === 'health') { Http::json(['ok'=>true,'app'=>'Ovix API','time'=>date('c')]); }
    if (!isset($routes[$r])) Http::error('Route inconnue: '.$r, 404);
    $ctrl = new $routes[$r]();
    // méthode = verbe http + action, ex: getList, postCreate — on simplifie: action = $a ?: 'index'
    $action = $a !== '' ? $a : 'index';
    $method = strtolower($m) . ucfirst($action); // ex getIndex, postCreate
    if (!method_exists($ctrl, $method)) {
      // fallback: action seule
      if (method_exists($ctrl, $action)) $method = $action;
      else Http::error("Action introuvable: $r/$action ($m)", 404);
    }
    $ctrl->$method($id);
  }
}

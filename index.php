<?php
define('OVIX', 1);
require __DIR__ . '/app/core/App.php';
use App\Core\App; use App\Core\Http; use App\Core\Router;
App::boot();
Http::cors();
try {
  Router::dispatch();
} catch (\Throwable $e) {
  $msg = App::debug() ? ($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine()) : 'Erreur serveur';
  Http::json(['error' => $msg], 500);
}

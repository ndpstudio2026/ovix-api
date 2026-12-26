<?php
namespace App\Core;
class App {
  private static array $cfg = [];
  public static function boot(): void {
    if (!self::$cfg) self::$cfg = require __DIR__ . '/../config/config.php';
    spl_autoload_register(function($class){
      if (strpos($class, 'App\\') !== 0) return;
      $path = __DIR__ . '/../' . str_replace(['App\\','\\'], ['','/'], $class) . '.php';
      $map = ['/core/'=>'/core/','/models/'=>'/models/','/services/'=>'/services/','/controllers/'=>'/controllers/'];
      // namespaces map to folders lowercased
      $rel = str_replace('App\\','',$class);
      $parts = explode('\\',$rel);
      $folder = strtolower(array_shift($parts));
      $file = __DIR__ . '/../' . $folder . '/' . implode('/',$parts) . '.php';
      if (is_file($file)) require $file;
    });
  }
  public static function config(string $key) { return self::$cfg[$key] ?? null; }
  public static function debug(): bool { return (bool)(self::$cfg['app']['debug'] ?? false); }
}

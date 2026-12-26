<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class AuthController {
  // POST /auth/login { email, password }
  public function postLogin($id = null): void {
    $b = Http::body();
    $email = strtolower(trim($b['email'] ?? ''));
    $pass = (string)($b['password'] ?? '');
    if (!$email || !$pass) Http::error('Email et mot de passe requis');
    $u = Db::one("SELECT * FROM users WHERE email=?", [$email]);
    if (!$u || !password_verify($pass, $u['pass_hash'])) Http::error('Identifiants incorrects', 401);
    $token = Auth::issue((int)$u['id']);
    $ferme = $u['ferme_id'] ? Db::one("SELECT * FROM fermes WHERE id=?", [$u['ferme_id']]) : null;
    unset($u['pass_hash']);
    Http::json([
      'token' => $token,
      'user' => [
        'id'=>(int)$u['id'], 'nom'=>$u['nom'], 'email'=>$u['email'], 'role'=>$u['role'],
        'fermeId'=>$u['ferme_id'] ? (int)$u['ferme_id'] : null,
        'fermeNom'=>$ferme['nom'] ?? null,
        'subEnd'=>$ferme['subscription_end'] ?? null,
        'daysLeft'=>Sub::daysLeft($u['ferme_id'] ? (int)$u['ferme_id'] : null),
      ],
    ]);
  }
  // GET /auth/me
  public function getMe($id = null): void {
    $u = Auth::require();
    $ferme = $u['ferme_id'] ? Db::one("SELECT * FROM fermes WHERE id=?", [$u['ferme_id']]) : null;
    Http::json(['user'=>[
      'id'=>(int)$u['id'],'nom'=>$u['nom'],'email'=>$u['email'],'role'=>$u['role'],
      'fermeId'=>$u['ferme_id'] ? (int)$u['ferme_id'] : null,
      'fermeNom'=>$ferme['nom'] ?? null,
      'subEnd'=>$ferme['subscription_end'] ?? null,
      'daysLeft'=>Sub::daysLeft($u['ferme_id'] ? (int)$u['ferme_id'] : null),
    ]]);
  }
  // POST /auth/logout
  public function postLogout($id = null): void { Auth::logout(); Http::json(['ok'=>true]); }
}

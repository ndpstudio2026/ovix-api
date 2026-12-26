<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub, App};
class AuthController {
  // POST /auth/signup { nom, email, password, ferme, lieu?, poules? } — inscription libre-service
  public function postSignup($id = null): void {
    $b = Http::body();
    $email = strtolower(trim($b['email'] ?? ''));
    $pass = (string)($b['password'] ?? '');
    $gerant = trim($b['nom'] ?? '');
    $ferme = trim($b['ferme'] ?? '');
    if (!$email || !$pass || !$gerant || !$ferme) Http::error('Veuillez remplir tous les champs requis');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) Http::error('Email invalide');
    if (strlen($pass) < 6) Http::error('Mot de passe trop court (6 caractères minimum)');
    if (Db::val("SELECT id FROM users WHERE email=?", [$email])) Http::error('Un compte existe déjà avec cet email');
    $trial = (int)App::config('app')['trial_days'];
    $fid = Db::insert("INSERT INTO fermes (nom,lieu,poules,subscription_end) VALUES (?,?,?, DATE_ADD(CURDATE(), INTERVAL ? DAY))",
      [$ferme, $b['lieu'] ?? null, (int)($b['poules'] ?? 0), $trial]);
    $uid = Db::insert("INSERT INTO users (nom,email,pass_hash,role,ferme_id) VALUES (?,?,?,?,?)",
      [$gerant, $email, password_hash($pass, PASSWORD_DEFAULT), 'admin', $fid]);
    Db::q("UPDATE fermes SET owner_id=? WHERE id=?", [$uid, $fid]);
    Db::insert("INSERT INTO notifications (ferme_id,message,type) VALUES (?,?,?)",
      [$fid, "Bienvenue sur Ovix ! Votre essai gratuit de $trial jours a démarré.", 'success']);
    Http::json(['ok' => true, 'essaiJours' => $trial, 'email' => $email]);
  }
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

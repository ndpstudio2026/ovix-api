<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class EquipeController {
  const CNSS = 0.036; // part salariale CNSS Bénin
  public function getIndex($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $items = Db::all("SELECT id,nom,email,role,poste,salaire,embauche FROM users WHERE ferme_id=? AND role IN ('admin','employe') ORDER BY role, nom", [$f]);
    $masse = (float)Db::val("SELECT COALESCE(SUM(salaire),0) FROM users WHERE ferme_id=? AND role='employe'", [$f]);
    Http::json(['items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'nom'=>$r['nom'],'email'=>$r['email'],
      'role'=>$r['role'],'poste'=>$r['poste'],'salaire'=>(float)$r['salaire'],'embauche'=>$r['embauche']], $items),
      'masse'=>$masse]);
  }
  // POST /equipe/create { nom, email, password, poste, salaire, embauche }
  public function postCreate($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $b = Http::body();
    $email = strtolower(trim($b['email']??''));
    if (!trim($b['nom']??'') || !$email || !($b['password']??'')) Http::error('Nom, email et mot de passe requis');
    if (Db::val("SELECT id FROM users WHERE email=?", [$email])) Http::error('Cet email existe déjà');
    $nid = Db::insert("INSERT INTO users (nom,email,pass_hash,role,ferme_id,poste,salaire,embauche) VALUES (?,?,?,?,?,?,?,?)",
      [trim($b['nom']),$email,password_hash($b['password'],PASSWORD_DEFAULT),'employe',$f,$b['poste']??null,(float)($b['salaire']??0),$b['embauche']??date('Y-m-d')]);
    Http::json(['id'=>$nid,'ok'=>true]);
  }
  // GET /equipe/paie/{id}  -> fiche de paie
  public function getPaie($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $e = Db::one("SELECT id,nom,poste,salaire,embauche FROM users WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    if (!$e) Http::error('Employé introuvable',404);
    $brut=(float)$e['salaire']; $cnss=round($brut*self::CNSS); $net=$brut-$cnss;
    Http::json(['employe'=>['id'=>(int)$e['id'],'nom'=>$e['nom'],'poste'=>$e['poste'],'embauche'=>$e['embauche']],
      'brut'=>$brut,'cnss'=>$cnss,'tauxCnss'=>self::CNSS,'net'=>$net,'periode'=>date('Y-m')]);
  }
  public function deleteItem($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    Db::q("DELETE FROM users WHERE id=? AND ferme_id=? AND role='employe'", [(int)$id,$f]);
    Http::json(['ok'=>true]);
  }
}

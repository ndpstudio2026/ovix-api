<?php
namespace App\Controllers;
use App\Core\{Db, Http, Auth, Sub};
class FinancesController {
  public function getIndex($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $mois = date('Y-m');
    $items = Db::all("SELECT * FROM finances WHERE ferme_id=? ORDER BY date DESC, id DESC LIMIT 80", [$f]);
    $rev = (float)Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='revenu' AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]);
    $dep = (float)Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='depense' AND DATE_FORMAT(date,'%Y-%m')=?", [$f,$mois]);
    Http::json([
      'items'=>array_map(fn($r)=>['id'=>(int)$r['id'],'type'=>$r['type'],'montant'=>(float)$r['montant'],
        'categorie'=>$r['categorie'],'date'=>$r['date'],'note'=>$r['note'],
        'justificatif'=>$r['justificatif'] ? ('uploads/'.$r['justificatif']) : null], $items),
      'revenus'=>$rev,'depenses'=>$dep,'solde'=>$rev-$dep,
    ]);
  }
  // POST /finances/create  (multipart: type,montant,categorie,date,note + file "justificatif")
  public function postCreate($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    // supporte JSON ou multipart
    $isMp = !empty($_POST);
    $b = $isMp ? $_POST : Http::body();
    $type = ($b['type'] ?? 'depense') === 'revenu' ? 'revenu' : 'depense';
    $montant = (float)($b['montant'] ?? 0);
    if ($montant<=0) Http::error('Montant invalide');
    $just = null;
    if (!empty($_FILES['justificatif']['tmp_name']) && is_uploaded_file($_FILES['justificatif']['tmp_name'])) {
      $just = $this->saveUpload($_FILES['justificatif']);
    }
    $nid = Db::insert("INSERT INTO finances (ferme_id,type,montant,categorie,date,note,justificatif) VALUES (?,?,?,?,?,?,?)",
      [$f,$type,$montant,$b['categorie']??null,$b['date']??date('Y-m-d'),$b['note']??null,$just]);
    Http::json(['id'=>$nid,'ok'=>true,'justificatif'=>$just?('uploads/'.$just):null]);
  }
  // GET /finances/rapport?from=YYYY-MM-DD&to=YYYY-MM-DD
  public function getRapport($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
    $rows = Db::all("SELECT type, categorie, SUM(montant) m FROM finances WHERE ferme_id=? AND date BETWEEN ? AND ? GROUP BY type, categorie ORDER BY type, m DESC", [$f,$from,$to]);
    $rev = (float)Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='revenu' AND date BETWEEN ? AND ?", [$f,$from,$to]);
    $dep = (float)Db::val("SELECT COALESCE(SUM(montant),0) FROM finances WHERE ferme_id=? AND type='depense' AND date BETWEEN ? AND ?", [$f,$from,$to]);
    Http::json(['from'=>$from,'to'=>$to,'revenus'=>$rev,'depenses'=>$dep,'solde'=>$rev-$dep,
      'parCategorie'=>array_map(fn($r)=>['type'=>$r['type'],'categorie'=>$r['categorie'],'montant'=>(float)$r['m']],$rows)]);
  }
  public function deleteItem($id = null): void {
    $u = Auth::requireAdmin(); Sub::guard($u); $f=(int)$u['ferme_id'];
    $row = Db::one("SELECT justificatif FROM finances WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    if ($row && $row['justificatif']) @unlink(__DIR__.'/../../uploads/'.$row['justificatif']);
    Db::q("DELETE FROM finances WHERE id=? AND ferme_id=?", [(int)$id,$f]);
    Http::json(['ok'=>true]);
  }
  private function saveUpload(array $file): string {
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
    $fi = new \finfo(FILEINFO_MIME_TYPE); $mime = $fi->file($file['tmp_name']);
    if (!isset($allowed[$mime])) Http::error('Type de fichier non autorisé (JPG, PNG, WEBP, PDF)');
    if ($file['size'] > 8*1024*1024) Http::error('Fichier trop volumineux (max 8 Mo)');
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $dir = __DIR__ . '/../../uploads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dir.$name)) Http::error('Échec de l’enregistrement du fichier',500);
    return $name;
  }
}

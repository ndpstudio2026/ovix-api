# Ovix — API (backend PHP / MySQL)

API REST pour l'application Ovix (gestion avicole). Conçue pour un hébergement
mutualisé type **Hostinger** (PHP 8+, MySQL). Aucune dépendance externe.

## Installation (Hostinger)

1. Créez une base MySQL dans hPanel, notez `nom / utilisateur / mot de passe`.
2. Copiez le dossier `ovix-api/` dans un sous-domaine (ex. `api.votredomaine.com`).
3. Ouvrez `app/config/config.php` et renseignez :
   - `db` : identifiants MySQL
   - `fedapay.secret` : votre clé secrète FedaPay (commencez en **sandbox** pour tester)
   - `app.url` : l'URL publique de l'app
4. Ouvrez une fois `https://api.votredomaine.com/install.php` dans le navigateur
   → crée les tables + un compte **Super Admin** et une ferme de démo.
5. **Supprimez `install.php`** et changez les mots de passe affichés.

## Points d'entrée (toutes les routes sous `/api`)

| Méthode | Route | Rôle | Description |
|--------|-------|------|-------------|
| POST | `/auth/login` | public | connexion `{email,password}` → token |
| GET  | `/dashboard` | connecté | indicateurs de la ferme |
| GET/POST | `/production` · `/production/create` | connecté | œufs du jour, saisie |
| POST | `/ventes/create` | connecté | vente d'œufs → revenu + notif ferme |
| GET/POST | `/stocks` · `/stocks/create` · `/stocks/retrait` | connecté/admin | stock, retrait + alerte seuil |
| GET/POST | `/finances` · `/finances/create` · `/finances/rapport` | admin | transactions, upload facture, rapport |
| GET/POST | `/rappels` … | connecté | rappels |
| GET/POST | `/equipe` · `/equipe/create` · `/equipe/paie/{id}` | admin | équipe, fiche de paie CNSS |
| GET/POST | `/notifications` · `/notifications/lire` | connecté | notifications ferme |
| GET/POST | `/billing` · `/billing/checkout` · `/billing/webhook` | admin/FedaPay | abonnement |
| GET/POST | `/admin/fermes` · `/admin/bonus` · `/admin/ferme` | super admin | facturation, mois bonus |
| POST | `/push/register` | connecté | enregistre le token push de l'appareil |

Authentification : en-tête `Authorization: Bearer <token>`.

## Abonnement (FedaPay)

- **5 000 FCFA / ferme / mois**, **14 jours d'essai** à la création d'une ferme.
- **Blocage total** à l'expiration : toute route (hors super admin) répond **402**
  jusqu'au renouvellement.
- `POST /billing/checkout` crée une transaction FedaPay et renvoie une URL de paiement.
- FedaPay confirme via `POST /billing/webhook` → l'abonnement est prolongé d'1 mois.
  ⚠ En production, **vérifiez la signature** FedaPay (en-tête `X-FEDAPAY-SIGNATURE`)
  dans `BillingController::postWebhook`.
- Le **super admin** voit toutes les fermes et peut offrir des **mois bonus** gratuits.

## Sécurité

- Mots de passe hachés (`password_hash`), tokens aléatoires 256 bits avec expiration.
- Accès par rôle (`super_admin` / `admin` / `employe`) vérifié côté serveur.
- Uploads restreints (JPG/PNG/WEBP/PDF, 8 Mo max), exécution PHP désactivée dans `uploads/`.
- `app/` protégé par `.htaccess`.

## Structure
```
index.php              routeur d'entrée
database.sql           schéma MySQL
install.php            installateur (à supprimer après usage)
app/
  config/config.php    identifiants (à remplir)
  core/                App, Db, Http, Router, Auth, Sub (abonnement)
  services/FedaPay.php intégration paiement
  controllers/         un contrôleur par module
uploads/               justificatifs (hors exécution PHP)
```

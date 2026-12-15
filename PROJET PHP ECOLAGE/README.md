# Gestion Paiement Écolage ISINFO — version PHP

Même application que la version Python/Flask (mêmes pages, mêmes règles de calcul,
même base de données MySQL), réécrite en **PHP 8** sans framework ni Composer.

## Prérequis
- XAMPP (Apache + MySQL/MariaDB) avec **PHP 8.1 ou plus récent**
- Extensions PHP : `pdo_mysql`, `mbstring`, `iconv` (activées par défaut dans XAMPP)

## Installation avec XAMPP (Apache)
1. Copiez le dossier `ISINFO_ECOLAGE_PHP` dans `C:\xampp\htdocs\`.
2. Copiez `.env.example` en `.env`, puis renseignez votre base :
   ```
   DB_HOST=localhost
   DB_PORT=3306
   DB_USER=root
   DB_PASSWORD=
   DB_NAME=gestion_ecolage
   SECRET_KEY=une-longue-phrase-secrete
   ```
3. **Base existante** (celle de la version Python) : rien à importer, l'application la réutilise
   telle quelle. Les colonnes récentes manquantes (adresse, photo, code_classe, frais) sont
   ajoutées automatiquement au premier lancement.
   **Nouvelle base** : importez `sql/schema_gestion_ecolage.sql` dans phpMyAdmin.
4. Vérifiez la connexion : `C:\xampp\php\php.exe outils\test_connexion.php`
5. Ouvrez **http://localhost/ISINFO_ECOLAGE_PHP/**

> `mod_rewrite` doit être actif (il l'est par défaut dans XAMPP). Le fichier `.htaccess`
> fourni redirige toutes les adresses vers `index.php` et bloque l'accès à `app/`, `views/`,
> `outils/`, `sql/` et `.env`.

## Lancement sans Apache (serveur intégré PHP)
Double-cliquez `demarrer.bat`, puis ouvrez http://localhost:8000
(MySQL doit quand même être démarré dans XAMPP).

## Comptes
- Les mots de passe créés avec la version Python restent valables.
  La **première** connexion d'un ancien compte peut prendre ~15 secondes (vérification de
  l'ancien format scrypt en PHP pur) ; le mot de passe est ensuite converti automatiquement
  au format PHP (bcrypt) et les connexions suivantes sont instantanées.
- Créer ou réinitialiser un compte :
  `php outils/creer_compte.php --user=responsable --password=NouveauMotDePasse`

## Correspondance avec la version Python
| Python (Flask)              | PHP                               |
|-----------------------------|-----------------------------------|
| `app.py`, `routes/*.py`     | `index.php`, `app/controllers/*.php` |
| `models/*.py` (SQLAlchemy)  | `app/models.php` (PDO)            |
| `utils/calculs.py`          | `app/calculs.php`                 |
| `utils/validation.py`       | `app/validation.php`              |
| `templates/*.html` (Jinja)  | `views/*.php`                     |
| ReportLab (PDF)             | `app/pdf.php` (générateur intégré) |
| `creer_compte.py`, `test_connexion.py` | `outils/*.php`         |

## Structure
```
index.php          point d'entrée + routes
.htaccess          réécriture d'URL et protections
app/               configuration, base de données, modèles, calculs, PDF, contrôleurs
views/             pages (gabarit commun : views/layout.php)
static/            CSS, images, photos des étudiants (static/uploads/photos)
outils/            scripts en ligne de commande
sql/               schéma et migration MySQL
```

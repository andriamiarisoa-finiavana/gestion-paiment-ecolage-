# Guide d'installation — Gestion des paiements d'écolage IS-INFO

Ce guide explique comment installer localement le projet PHP avec XAMPP, importer sa structure MySQL/MariaDB et créer le compte responsable.

## 1. Prérequis

- Windows
- XAMPP avec Apache et MySQL/MariaDB
- PHP 8.1 ou une version plus récente
- Extensions PHP `pdo_mysql`, `mbstring` et `iconv` activées

Dans le panneau XAMPP, Apache et MySQL doivent être démarrés pour l'installation via phpMyAdmin.

## 2. Copier le projet

1. Décompresser le projet.
2. Copier le dossier de l'application dans `C:\xampp\htdocs\`.
3. Pour suivre les exemples ci-dessous, nommer le dossier `ISINFO_ECOLAGE_PHP`.

Le point d'entrée de l'application est `index.php`. Le fichier `.htaccess` fourni utilise la réécriture d'URL Apache (`mod_rewrite`).

## 3. Préparer la configuration locale

À la racine du projet, copier `.env.example` et nommer la copie `.env`.

Ouvrir `.env` et vérifier les paramètres locaux :

```ini
DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASSWORD=
DB_NAME=gestion_ecolage
SECRET_KEY=remplacer-par-une-longue-cle-secrete-aleatoire
```

Adapter `DB_USER` et `DB_PASSWORD` aux identifiants MySQL/MariaDB de l'ordinateur. Utiliser une clé `SECRET_KEY` longue et aléatoire. Ne jamais publier `.env` sur GitHub ; seul `.env.example` sans secret réel doit être partagé.

## 4. Créer la base de données

1. Ouvrir `http://localhost/phpmyadmin`.
2. Aller dans l'onglet **Importer**.
3. Choisir `sql/schema_gestion_ecolage.sql` dans le projet.
4. Lancer l'importation.

Le script SQL fourni crée et sélectionne la base `gestion_ecolage`, puis crée les tables nécessaires.

**Attention :** cette étape est destinée à une installation neuve. Ne pas importer ce schéma sur une base existante contenant des données à conserver sans sauvegarde et vérification préalables.

## 5. Vérifier la connexion à la base

Ouvrir l'invite de commandes Windows, se placer à la racine du projet puis exécuter :

```bat
C:\xampp\php\php.exe outils\test_connexion.php
```

Le script diagnostique la connexion et vérifie la présence des principales tables. Il ne doit pas être exécuté depuis un navigateur.

Si la connexion échoue, vérifier que MySQL est démarré et contrôler `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` et `DB_NAME` dans `.env`.

## 6. Créer le compte responsable

À la racine du projet, exécuter :

```bat
C:\xampp\php\php.exe outils\creer_compte.php --user=responsable
```

Le script demande le mot de passe dans la fenêtre de commande. Choisir un mot de passe fort et le conserver en lieu sûr.

Utiliser la version corrigée de `outils/creer_compte.php` fournie séparément, qui correspond à la colonne `mot_de_passe` du schéma SQL. Vérifier que cette version corrigée est bien présente dans le dossier avant l'exécution et avant l'envoi sur GitHub.

Ne pas inscrire un vrai mot de passe dans le README, le dépôt GitHub ou une capture d'écran.

## 7. Lancer l'application

### Avec Apache (XAMPP)

Ouvrir :

`http://localhost/ISINFO_ECOLAGE_PHP/`

### Avec le serveur PHP intégré

Double-cliquer sur `demarrer.bat`, ou exécuter à la racine :

```bat
demarrer.bat
```

Puis ouvrir :

`http://localhost:8000`

MySQL doit rester démarré dans XAMPP, même si l'application est lancée avec le serveur PHP intégré.

## 8. Connexion

Ouvrir la page de connexion de l'application et utiliser le compte responsable créé à l'étape 6. Après la première connexion, configurer les paramètres de l'application selon l'environnement de démonstration.

## 9. Sécurité avant publication sur GitHub

Pour un dépôt public :

- Publier le code source et `sql/schema_gestion_ecolage.sql`.
- Publier `.env.example`, jamais `.env`.
- Ne pas publier de sauvegarde de base de données réelle.
- Ne pas publier de photos d'étudiants, de reçus réels ni d'exports contenant des données personnelles.
- Vérifier qu'aucun mot de passe, jeton ou identifiant privé ne se trouve dans les fichiers.
- Pour une démonstration, utiliser uniquement des données fictives créées spécialement à cet effet.

## 10. Dépannage rapide

| Problème | Vérification |
|---|---|
| Erreur de connexion MySQL | MySQL démarré, nom de base et identifiants dans `.env` |
| `could not find driver` | Activer `pdo_mysql` dans la configuration PHP de XAMPP |
| Page introuvable ou URL incorrecte avec Apache | Vérifier `mod_rewrite` et `.htaccess` |
| Port 8000 déjà utilisé | Fermer l'autre serveur local ou utiliser Apache avec l'URL indiquée plus haut |
| Tables manquantes | Réimporter le schéma uniquement dans une base neuve ou vérifier la base ciblée |

---

**Projet :** Gestion des paiements d'écolage IS-INFO  
**Technologies indiquées dans le projet :** PHP, PDO, MySQL/MariaDB, HTML/CSS/JavaScript.

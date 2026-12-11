# Audiora

Audiora est une application web de découverte et de recommandation musicale. Elle permet aux utilisateurs de rechercher des titres via l'API Deezer, de gérer leurs favoris et leurs playlists, et de recevoir des recommandations à partir de leurs préférences et de leur historique d'écoute.

## Fonctionnalités

- Inscription, connexion et gestion de session.
- Gestion des rôles utilisateur et administrateur.
- Recherche de titres musicaux à l'aide de l'API Deezer.
- Classement des résultats de recherche avec un moteur TF-IDF en Python lorsque Python est disponible.
- Ajout et retrait de titres des favoris.
- Création et gestion de playlists.
- Enregistrement et gestion de l'historique d'écoute.
- Profil utilisateur, avatar et photos.
- Recommandations basées sur l'artiste favori, les artistes les plus écoutés et les genres musicaux renseignés.
- Pages d'administration pour gérer les utilisateurs et les playlists.

## Technologies

- **Backend :** PHP (avec PDO).
- **Frontend :** HTML, CSS et JavaScript.
- **Base de données :** MySQL.
- **Recherche et données musicales :** API Deezer.
- **Classement de recherche :** Python (moteur TF-IDF).
- **Tests :** PHPUnit 9.6.

## Structure du projet

```text
audiora/
├── config/                 # Configuration de la connexion à MySQL
├── controller/             # Contrôleurs PHP
├── model/                  # Modèles et logique métier
├── python/
│   └── tfidf_engine.py     # Classement des résultats par TF-IDF
├── tests/
│   ├── Integration/
│   ├── Robustness/
│   ├── Security/
│   └── Unit/
├── view/
│   ├── css/                # Feuilles de style
│   └── js/                 # Scripts JavaScript
├── uploads/                # Fichiers téléversés par les utilisateurs (créés à l'exécution)
├── composer.json
├── composer.lock
├── index.php               # Point d'entrée de l'application
└── phpunit.xml             # Configuration de PHPUnit
```

## Prérequis

- PHP **8.0 ou plus récent**.
- MySQL ou MariaDB.
- Apache (par exemple via XAMPP).
- Extensions PHP `pdo_mysql` et `curl`.
- Python 3 pour activer le classement TF-IDF (facultatif : la recherche Deezer conserve un mode de secours sans Python).
- Composer, uniquement si vous souhaitez installer et exécuter les outils de test.

## Installation locale avec XAMPP

1. Copiez le dossier `audiora` dans `C:\xampp\htdocs\`.
2. Démarrez Apache et MySQL depuis le panneau de contrôle XAMPP.
3. Ouvrez phpMyAdmin (`http://localhost/phpmyadmin`) et créez une base de données nommée **`audiora`**.
4. Importez dans cette base le fichier SQL contenant le schéma et les données de votre projet.
5. Vérifiez les paramètres de connexion dans `config/database.php` :

   ```php
   $host = 'localhost';
   $dbname = 'audiora';
   $user = 'root';
   $pass = '';
   ```

   Adaptez ces valeurs à votre installation locale si nécessaire.
6. Ouvrez `http://localhost/audiora/index.php`.

> **Important — base de données :** le ZIP fourni ne contient pas de fichier `.sql`. Il faut exporter la base de données utilisée par votre version fonctionnelle du projet depuis phpMyAdmin, puis ajouter cet export au dépôt (par exemple dans `database/audiora.sql`) avant que d'autres personnes puissent installer l'application. Sans le schéma SQL, l'application ne peut pas créer automatiquement ses tables.

## Configuration de Python (facultative)

Le moteur TF-IDF se trouve dans `python/tfidf_engine.py`. Le contrôleur de recherche tente d'utiliser la commande `python`. Si votre système utilise une autre commande (par exemple `python3`), adaptez la constante `PYTHON_BIN` dans `controller/SearchController.php`.

Si Python n'est pas disponible, le contrôleur prévoit un mode de secours qui renvoie les résultats Deezer sans classement TF-IDF.

## Tests

Les dépendances de développement sont gérées par Composer :

```bash
composer install
```

Puis lancez les tests depuis la racine du projet :

```bash
vendor/bin/phpunit
```

## API Deezer

La recherche musicale utilise l'API publique Deezer. Une connexion Internet est donc nécessaire pour récupérer les résultats musicaux.

## Sécurité et données personnelles

- Ne publiez jamais de mots de passe, clés privées, jetons ou identifiants réels.
- N'ajoutez pas au dépôt les photos, avatars ou autres fichiers personnels téléversés pendant vos essais.
- Pour un déploiement public, configurez des identifiants MySQL dédiés et désactivez l'affichage des erreurs PHP.
- Vérifiez les données et les comptes de démonstration avant de publier une éventuelle copie de la base.

## Auteur

Projet universitaire réalisé dans le cadre de la Licence en Informatique.

---

*Audiora — plateforme web de découverte et de recommandation musicale.*

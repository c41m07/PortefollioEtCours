# Audit initial — 13 octobre 2026

Branche initiale : main. Répertoire propre ; branche feature/portfolio-redesign créée avant modification.

Application statique : index.html, fragments HTML complets injectés avec fetch, CSS non structuré, JS sans Stimulus. Aucun composer.json, package.json, Symfony, Doctrine, migration, administration ou test. Le contact simulait un succès par alert. README et Makefile orientés serveur PHP statique et Docker MariaDB. Configuration Docker historique avec mot de passe de développement en clair : ne pas utiliser en production.

PHP 8.4.16, PDO MySQL/SQLite, intl, mbstring, XML et Node 24 disponibles. Dépendances vérifiées par résolution Composer réelle ; Symfony 8.1 stable choisi.

Préservation : intégralité de Cours/, src/pages/, src/asset/, index.html et volume mariadb/. Aucune migration sur la base historique. Les projets vérifiables sont CV HTML/CSS, Mon musée et Todo list. Vite & Gourmand, Orvion et Diablo IV Calculator ne sont pas documentés ici : pas de fiches inventées. Le CV historique comporte des coordonnées personnelles et ne sera pas rendu public automatiquement.

Remplacement : interface principale, formulaire simulé, navigation injectée et splash bloquant. Ajout d’un point d’entrée public/ ; fichiers historiques conservés hors de la racine web.

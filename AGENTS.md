# Portfolio Symfony

## Cadrer le changement

- Définir le résultat observable, les contraintes et la preuve de réussite. Choisir la mise en œuvre la plus simple compatible avec l’existant.
- Effort de raisonnement conseillé : `medium` pour le courant ; augmenter pour les migrations, la sécurité, la concurrence ou un échec difficile à expliquer.
- Vérifier les hypothèses dans le code, les tests et les versions installées (`composer.json`, `composer.lock`, `symfony.lock`). Si le diagnostic ne tient pas, reproduire l’échec, consulter les journaux de développement et essayer une autre approche dans le périmètre. Demander une précision seulement si une décision importante reste ouverte.

## Contraintes du projet

- Respecter le socle Doctrine/MySQL, Twig, Stimulus et EasyAdmin. Préserver les cours, les médias historiques et les modifications en cours. Ne pas publier de documents privés ni inventer de réalisations.
- Garder les contrôleurs `AbstractController` minces et déléguer aux services. Utiliser les attributs PHP (routes comprises), l’autowiring et l’autoconfiguration ; générer les URL avec Twig.
- Préférer les composants Symfony et les recettes Flex aux implémentations maison. Pour les entrées, utiliser Form et Validator ou, selon les composants disponibles, `MapRequestPayload` et `MapQueryString`. Privilégier les DTO immuables et Symfony Lock pour l’exclusion mutuelle.
- Préserver les contrôles d’accès, CSRF, la limitation des tentatives et la validation des images. Ne jamais versionner de secret : utiliser `.env.local` ou le coffre Symfony. Ne pas désactiver les vérifications GitGuardian.
- Faire évoluer le schéma par migrations Doctrine relues, jamais par SQL direct ou `doctrine:schema:update`. Vérifier la base cible avant toute écriture. Ne pas modifier les volumes, réseaux ou services partagés avec les autres applications.

## Vérifier et livrer

Suivre le [workflow du projet](docs/DEV-WORKFLOW.md) depuis la racine. Choisir les contrôles selon le changement :

- Documentation : vérifier les liens, les commandes citées et le diff.
- Code : respecter le style Symfony et lancer `make check`. Tester le comportement depuis le point d’entrée réel (`WebTestCase` pour HTTP, `KernelTestCase` pour les services). `make test` prépare et modifie la base SQLite de test.
- Interface : compiler avec `make assets`, vérifier le parcours au clavier et sur mobile, ainsi que l’accès au contenu sans JavaScript. Réserver `make test-browser` à un site de test isolé : il peut créer des données.

Distinguer les résultats observés, les contrôles non exécutés et les blocages. Ne pas confondre publication d’une branche, fusion et déploiement.

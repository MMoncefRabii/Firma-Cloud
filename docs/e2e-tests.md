# Tests end-to-end

Les tests E2E utilisent Playwright avec Chromium. Ils parcourent l'interface web et vérifient aussi un état enregistré en base de données.

## Pré-requis

- PHP et Composer installés, avec l'application et ses dépendances configurées.
- Node.js et npm.
- Les extensions PHP requises par le projet, dont PDO SQLite.

## Installer et lancer

Depuis la racine du projet :

```powershell
npm install
npm run e2e:install
npm run test:e2e
```

Le serveur PHP de test écoute sur `http://127.0.0.1:8000`. Les tests créent `var/e2e.sqlite`, construisent son schéma et chargent uniquement les données E2E. Ce fichier dédié est supprimé puis recréé au début de chaque exécution ; aucune base de développement n'est utilisée.

Le compte de démonstration est `e2e@example.test` avec le mot de passe `E2eTest!2026`. Ces identifiants sont réservés à la base E2E locale. On peut les remplacer avec les variables d'environnement `E2E_USER_EMAIL` et `E2E_USER_PASSWORD`.

## Parcours actuellement couverts

- Connexion réussie, affichage de la page d'accueil, puis vérification directe que `is_online` est enregistré à `true` en base.
- Rejet d'un mot de passe incorrect et maintien sur la page de connexion.

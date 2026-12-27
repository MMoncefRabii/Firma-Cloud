# Tests d’intégration

## Objectif

Les tests d’intégration vérifient que les composants fonctionnent ensemble : contrôleurs, formulaires, services, repositories, Doctrine et systèmes externes. Les appels aux fournisseurs externes doivent être simulés afin que la suite reste déterministe et ne dépende ni d’un compte tiers ni du réseau.

## Exécution

Depuis la racine du projet :

```bash
# Exécuter uniquement les tests d’intégration
php bin/phpunit tests/Integration --no-coverage

# Exécuter toute la suite PHPUnit
php bin/phpunit --no-coverage
```

Les tests nécessitant Doctrine doivent utiliser une base dédiée à l’environnement `test`, configurée par `DATABASE_URL` et distincte de toute base contenant des données réelles. Les tests qui n’ont besoin que d’un service externe simulé ne doivent pas nécessiter de connexion à la base.

## Couverture actuelle

| Test | Scénarios couverts | Dépendances externes |
|---|---|---|
| `tests/Integration/OpenWeatherServiceIntegrationTest.php` | Construction de la requête météo et décodage de la réponse, erreur HTTP remontée comme indisponibilité, refus si la clé API est absente. | Client HTTP Symfony simulé ; aucun accès réseau. |
| `tests/Integration/StripeCheckoutServiceIntegrationTest.php` | Création simulée d’une session de paiement avec les données de réservation, restauration du client HTTP Stripe global et refus d’une configuration invalide. | Client HTTP Stripe simulé ; aucun appel à Stripe. |

Ces tests couvrent les échanges entre les services et leurs clients HTTP ; ils ne constituent pas des tests contre les API réelles. Le reste de la suite, notamment les tests d’entités et de services, est principalement unitaire.

## Jeux de tests à compléter

Les scénarios ci-dessous constituent le périmètre d’intégration recommandé. Ils doivent utiliser des données isolées et nettoyer leurs effets de bord.

| Priorité | Domaine | Scénarios à couvrir |
|---|---|---|
| P1 | Authentification et comptes | Connexion locale et OAuth Google : redirections, erreurs, bannissement, archivage, restauration et rôles. Vérifier également l’accès aux pages protégées. |
| P1 | Réservations | Persister les entités avec MariaDB/MySQL ; vérifier les chevauchements de réservations confirmées avec `ConfirmedReservationOverlapValidatorTest`, et l’absence de conflit pour les réservations en attente. |
| P1 | Produits et images | Soumettre le formulaire de création/modification, valider l’image téléversée et vérifier son stockage, son remplacement et son nettoyage. |
| P1 | Panier et commandes | Synchroniser les articles du panier avec Doctrine, puis vérifier les quantités, suppressions et relations persistées. |
| P1 | Stock et notifications | Déclencher une notification lors d’une rupture de stock ; vérifier la persistance, l’envoi simulé et l’absence de doublon. |
| P1 | Projets et tâches | Modifier les tâches et vérifier que la progression et l’état du projet sont recalculés et persistés automatiquement. |
| P2 | Finance et rentabilité | Créer et modifier des revenus, dépenses, productions et opérations, puis vérifier les calculs et données de rentabilité retournées. |
| P2 | E-mails de compte | Tester les flux de récupération de mot de passe et de restauration de compte avec un transport de messagerie de test. |
| P2 | Comptes archivés | Vérifier que la purge supprime les comptes au-delà de 90 jours, préserve ceux dans le délai de restauration et traite les fichiers privés. |
| P2 | Stripe | Compléter les tests simulés avec les erreurs du fournisseur et le comportement des contrôleurs de réservation, sans appeler l’API réelle. |
| P2 | OpenWeather | Compléter les tests simulés avec les erreurs de transport, les réponses invalides et le comportement du contrôleur météo. |
| P2 | PDF | Générer les PDF des réservations et de la finance, puis vérifier le statut HTTP, le type de contenu et la sortie PDF sans dépendre de services externes. |

## Principes de mise en œuvre

- Utiliser une base de test dédiée pour les scénarios Doctrine et ne jamais exécuter de nettoyage destructif sur une base partagée.
- Préférer des fixtures minimales ou des transactions annulées après chaque test afin d’isoler les données.
- Simuler Stripe, OpenWeather et le transport d’e-mail ; ne pas utiliser de véritables clés API ni envoyer de vrais messages.
- Pour les tests de contrôleurs, vérifier les réponses HTTP et les effets persistés, pas uniquement l’appel d’une méthode.
- Éviter les assertions liées à des valeurs volatiles, comme les horodatages exacts ou les identifiants générés.
- Garder les tests ciblés exécutables indépendamment, puis lancer la suite complète avant de valider un changement.

# Plan des tests système PHPUnit

## Objectif

Un test système vérifie un parcours complet à travers l'application Symfony : requête HTTP, contrôleur, formulaire, sécurité, services, repositories et base de test. Il vérifie le résultat visible par l'utilisateur **et** les effets persistés. Il complète les tests unitaires et les tests d'intégration ; il ne les remplace pas.

Ce document précise, pour chaque parcours, le besoin vérifié et les composants concernés. Il décrit la couverture attendue, sans prétendre que ces tests sont déjà implémentés.

## Environnement et règles communes

- Utiliser PHPUnit et le client Symfony BrowserKit pour exécuter les parcours HTTP sans navigateur réel.
- Utiliser une base dédiée aux tests, distincte de toute base de développement ou de production. MariaDB/MySQL est préférable pour reproduire le déploiement ; SQLite peut servir si le schéma et les comportements testés y sont compatibles.
- Préparer les comptes et données avec des fixtures déterministes. Nettoyer ou réinitialiser les données entre les tests pour qu'ils soient indépendants.
- Tester la persistance en rechargeant les entités depuis Doctrine après les requêtes, et non uniquement en vérifiant la réponse HTTP.
- Simuler Stripe et les autres services externes ; ne jamais contacter leurs endpoints réels. Utiliser le transport de mail de test et un stockage temporaire pour les fichiers.
- Fournir un jeton CSRF valide pour les formulaires qui le requièrent. Vérifier également le refus d'une soumission invalide.
- Pour chaque requête protégée, vérifier le résultat pertinent : redirection vers la connexion, accès refusé (403), validation affichée ou succès. Ne pas imposer un code HTTP unique lorsque le comportement prévu est une redirection.

## Parcours système à couvrir

| Parcours / priorité | Besoin du test | Sur quoi agit le test | Résultat à vérifier |
|---|---|---|---|
| **Accès par rôle — très élevée** | S'assurer que chaque profil peut utiliser les fonctions prévues et ne peut pas appeler celles réservées à un autre rôle. | Connexion et session Symfony, contrôleurs et attributs de sécurité, `access_control`, éventuels voters ; profils `ROLE_CLIENT`, `ROLE_FOURNISSEUR`, `ROLE_AGRICULTEUR` et `ROLE_ADMIN`. | Pour chaque rôle : route autorisée accessible ; route interdite refusée ou redirigée ; les données d'un autre propriétaire ne sont ni visibles ni modifiables. Inclure un utilisateur anonyme. |
| **Connexion, déconnexion et session — très élevée** | Vérifier le cycle d'authentification local de bout en bout et l'invalidation de la session à la déconnexion. | Formulaire de connexion, fournisseur d'utilisateurs, firewall Symfony, stockage de session et route de déconnexion. | Identifiants valides : session authentifiée ; identifiants invalides : accès refusé sans session ; après déconnexion, une route protégée n'est plus accessible avec l'ancienne session. |
| **Cycle de vie d'un compte — très élevée** | Vérifier création, archivage, bannissement, restauration et purge, y compris les effets sur la connexion. | `UserController`, `AccountLifecycleController`, `AccountStatusUserChecker`, `UserRepository`, Doctrine, CSRF, session, e-mails de restauration et commande de purge. | Les changements de statut sont persistés ; un compte archivé ou banni ne peut plus s'authentifier ; l'archivage invalide la session ; un lien de restauration valide restaure le compte éligible ; un compte archivé depuis plus de 90 jours est purgé et un compte plus récent est conservé. |
| **CRUD des productions et ressources — élevée** | Vérifier la création, la consultation, la modification et la suppression de données agricoles. | `ProductionsController`, `RessourcesController`, entités `Productions` et `Ressources`, formulaires, repositories, Doctrine et contrôle de propriété. | Les données valides sont persistées ; les validations rejettent les données invalides ; les associations production-ressource restent cohérentes ; un autre utilisateur ne peut pas modifier ou supprimer ces données. |
| **CRUD des projets, tâches, équipements humains et collaborateurs — élevée** | Vérifier les opérations du cycle de projet et la cohérence de ses relations. | `ProjectController`, `TaskController`, `EmployesController`, `CollaborateurController`, `InfrastructuresController`, services métier et entités associées. | CRUD autorisé selon le rôle ; affectations et retraits de tâches/employés cohérents ; relations projet-collaborateur-infrastructure exactes ; progression et état du projet recalculés après modification des tâches. |
| **CRUD financier — élevée** | Vérifier l'enregistrement et la consultation des dépenses, revenus et opérations, ainsi que les calculs qui en dépendent. | `DepensesController`, `RevenusController`, `OperationController`, `FinanceController`, `ApiRentabiliteController`, entités financières, repositories et Doctrine. | Montants et associations persistés ; données non autorisées inaccessibles ; totaux et rentabilité correspondent aux opérations enregistrées et sont mis à jour après modification ou suppression. |
| **CRUD des produits et équipements — élevée** | Vérifier la gestion du catalogue, des stocks et des équipements proposés à la réservation. | `ProduitsController`, `EquipementsController`, entités `Produit` et `Equipements`, formulaires, repositories, validation et stockage d'images. | Création/modification/suppression cohérentes ; quantités et disponibilités respectent les règles métier ; les objets supprimés ne restent pas visibles dans les listes actives. |
| **Recherche, filtres, pagination et statistiques — élevée** | Garantir que les listes et tableaux de bord retournent les bons résultats pour les critères demandés. | Actions de liste des contrôleurs concernés, paramètres HTTP, repositories/QueryBuilder, pagination et `StatController`. | Les critères combinés filtrent correctement ; les résultats sont paginés sans doublon ni omission ; les statistiques reflètent les données persistées et respectent le périmètre du rôle/propriétaire. |
| **Cycle commande, paiement, livraison et annulation — très élevée** | Simuler le parcours d'achat complet et vérifier l'état de la commande et du stock à chaque transition. | `CommandesController`, `Commande`, `CommandeProduit`, `Produit`, panier, Doctrine et intégration Stripe simulée. | Une commande valide crée ses lignes ; les transitions paiement/livraison/annulation respectent les états autorisés ; l'échec du paiement ne marque pas la commande payée ; stock et panier sont synchronisés selon le comportement métier. |
| **Cycle de réservation — très élevée** | Vérifier demande, chevauchement, confirmation, paiement et annulation d'une réservation. | `ReservationsController`, `Reservations`, `Equipements`, validateur de chevauchement confirmé, Doctrine et Stripe simulé. | Un créneau disponible peut être réservé ; un chevauchement interdit est rejeté ; confirmation, paiement et annulation mettent à jour l'état attendu ; une réservation annulée ne bloque plus le créneau. |
| **Upload, remplacement et suppression d'image — élevée** | Vérifier le cycle du fichier en même temps que celui de l'entité produit. | Formulaire produit, contrôleur, `ProductImageStorage`, système de fichiers temporaire, nom/référence d'image enregistré en base. | Un fichier valide est stocké et affiché ; un fichier invalide est refusé ; le remplacement retire l'ancien fichier ; la suppression de l'entité nettoie le fichier lié sans supprimer un fichier extérieur à l'espace géré. |
| **Notifications internes et e-mails — élevée** | Vérifier les notifications générées par les actions utilisateur et les événements métier, notamment la rupture de stock. | Contrôleurs/services de notification, entité `Notification`, Doctrine, Symfony Mailer et transport de test. | Notification créée pour le bon destinataire et le bon événement ; pas de doublon inattendu ; les e-mails attendus sont envoyés au transport de test ; une erreur d'envoi n'est pas présentée comme un envoi réussi. |
| **Export PDF, météo et rentabilité — moyenne à élevée** | Garantir que les fonctions de sortie et les intégrations de lecture fonctionnent avec des données applicatives réelles. | Actions PDF de réservation/finance, templates Twig et Dompdf ; `WeatherController` et client HTTP simulé ; calculs et endpoint de rentabilité. | PDF généré avec les données et le contenu attendus ; météo affichée depuis une réponse simulée et comportement d'erreur vérifié ; rentabilité cohérente avec les revenus et dépenses persistés. |
| **Cycle complet multi-rôles — très élevée** | Vérifier que les sous-systèmes s'enchaînent correctement entre acteurs, plutôt que de fonctionner uniquement isolément. | Parcours HTTP du client, fournisseur, agriculteur et administrateur, avec les entités et services concernés ci-dessus. | Un scénario métier passe d'un acteur au suivant ; chaque acteur ne voit et ne modifie que ce qui lui est autorisé ; les changements réalisés par un acteur sont visibles dans l'étape suivante et restent cohérents en base. |

## Scénarios minimums pour chaque parcours

Pour chaque parcours retenu, prévoir au minimum :

1. un cas nominal avec un utilisateur et des données autorisés ;
2. un cas refusé (rôle incorrect, propriétaire incorrect ou statut incompatible) ;
3. un cas de validation invalide ;
4. une vérification de la réponse HTTP ou de la redirection ;
5. une vérification des données et relations après rechargement Doctrine ;
6. une vérification des effets secondaires pertinents (stock, session, fichier, notification ou e-mail).

## Ordre conseillé d'automatisation

1. Accès par rôle, connexion/déconnexion et cycle de vie des comptes.
2. CRUD métier et contrôle de propriété, puis recherche, pagination et statistiques.
3. Commandes, réservations, paiements simulés et synchronisation des stocks.
4. Fichiers, notifications, e-mails, PDF, météo et rentabilité.
5. Scénarios complets traversant plusieurs rôles et plusieurs sous-systèmes.

## État de la suite

La configuration PHPUnit charge le répertoire `tests/`. Le dépôt contient déjà des tests d'entités, de services, de sécurité, de validation et quelques intégrations simulées. La présence de ces tests ne signifie pas que les parcours système décrits ici sont couverts : la couverture système doit être ajoutée et vérifiée progressivement avec une base de test dédiée.

# Plan des tests unitaires PHPUnit — V1

Les tests portent sur la logique métier des entités sélectionnées et leurs associations, pas sur les simples getters et setters. Ils sont écrits sans accès à la base de données.

| Fichier de test | Entité | Besoin du test | Importance |
|---|---|---|---|
| [`UserEntityTest.php`](tests/Entity/UserEntityTest.php) | `User` | Vérifier les transitions d'archivage, les rôles et la synchronisation avec les projets. | Important pour préserver l'accès aux comptes et l'intégrité de leur cycle de vie. |
| [`ProjectEntityTest.php`](tests/Entity/ProjectEntityTest.php) | `Project` | Vérifier les callbacks d'horodatage et les associations projet-tâche-collaborateur-infrastructure. | Important pour garder les relations du projet cohérentes et ses dates à jour. |
| [`TaskEntityTest.php`](tests/Entity/TaskEntityTest.php) | `Task` | Vérifier l'ajout, le retrait et le remplacement de l'employé assigné. | Important pour éviter des affectations incohérentes entre tâches et employés. |
| [`EmployesEntityTest.php`](tests/Entity/EmployesEntityTest.php) | `Employes` | Vérifier le refus d'une embauche avant 18 ans et la synchronisation des tâches. | Important pour faire respecter les règles d'embauche et la cohérence des affectations. |
| [`ReservationsEntityTest.php`](tests/Entity/ReservationsEntityTest.php) | `Reservations` | Vérifier la durée minimale d'une réservation et son association aux notifications. | Important pour éviter les réservations de durée invalide et les notifications orphelines. |
| [`EquipementsEntityTest.php`](tests/Entity/EquipementsEntityTest.php) | `Equipements` | Vérifier la disponibilité selon le statut/date des réservations et le retrait d'une réservation. | Important pour empêcher la location d'un équipement déjà réservé. |
| [`CollaborateurEntityTest.php`](tests/Entity/CollaborateurEntityTest.php) | `Collaborateur` | Vérifier l'initialisation idempotente de la date de création et les relations projets/investissements. | Important pour fiabiliser le cycle de vie et les associations du collaborateur. |
| [`InvestmentEntityTest.php`](tests/Entity/InvestmentEntityTest.php) | `Investment` | Vérifier l'initialisation idempotente de la date de création et la relation aux collaborateurs. | Important pour garder la date de création stable et les participants synchronisés. |
| [`InfrastructuresEntityTest.php`](tests/Entity/InfrastructuresEntityTest.php) | `Infrastructures` | Vérifier l'ajout et le retrait d'un projet associé. | Important pour que les projets ne gardent pas une infrastructure qui a été retirée. |
| [`ProductionsEntityTest.php`](tests/Entity/ProductionsEntityTest.php) | `Productions` | Vérifier les callbacks d'horodatage et les associations avec revenus et dépenses. | Important pour suivre correctement les dates et les opérations financières d'une production. |
| [`RessourcesEntityTest.php`](tests/Entity/RessourcesEntityTest.php) | `Ressources` | Vérifier l'effacement des champs d'inventaire à la désactivation et les relations de production. | Important pour éviter de conserver des données d'inventaire incohérentes. |
| [`ProduitEntityTest.php`](tests/Entity/ProduitEntityTest.php) | `Produit` | Vérifier les changements de stock, la disponibilité et le rejet des quantités invalides. | Important pour empêcher les stocks négatifs et les réapprovisionnements invalides. |
| [`CommandeEntityTest.php`](tests/Entity/CommandeEntityTest.php) | `Commande` | Vérifier la synchronisation des lignes de commande lors de l'ajout et du retrait. | Important pour garder le contenu d'une commande cohérent avec ses lignes. |
| [`DepensesEntityTest.php`](tests/Entity/DepensesEntityTest.php) | `Depenses` | Vérifier que l'association d'une opération met aussi à jour le côté dépense. | Important pour éviter une dépense dont l'opération financière ne pointe pas vers elle. |
| [`RevenusEntityTest.php`](tests/Entity/RevenusEntityTest.php) | `Revenus` | Vérifier que l'association d'une opération met aussi à jour le côté revenu. | Important pour éviter un revenu dont l'opération financière ne pointe pas vers lui. |

## Tests unitaires additionnels

| Fichier de test | Composant | Besoin du test | Importance |
|---|---|---|---|
| [`ProjectServiceTest.php`](tests/Service/ProjectServiceTest.php) | `ProjectService` | Vérifier le pourcentage d'avancement et la mise à jour de l'état selon les tâches. | Important pour éviter qu'un projet affiche un état ou une progression incorrects. |
| [`ProductImageStorageTest.php`](tests/Service/ProductImageStorageTest.php) | `ProductImageStorage` | Vérifier les clés d'image autorisées, la suppression sûre et le refus d'un stockage sous la racine publique. | Important pour limiter les accès non sûrs aux fichiers d'images. |
| [`AccountStatusUserCheckerTest.php`](tests/Security/AccountStatusUserCheckerTest.php) | `AccountStatusUserChecker` | Vérifier que les comptes actifs passent et que les comptes bannis, archivés ou supprimés sont bloqués. | Important pour empêcher les comptes désactivés de s'authentifier. |
| [`ConfirmedReservationOverlapValidatorTest.php`](tests/Validator/ConfirmedReservationOverlapValidatorTest.php) | `ConfirmedReservationOverlapValidator` | Vérifier qu'un chevauchement confirmé produit une violation et qu'une réservation en attente est ignorée. | Important pour éviter les doubles réservations d'équipement. |
| [`CartTrackingServiceTest.php`](tests/Service/CartTrackingServiceTest.php) | `CartTrackingService` | Vérifier la création, la mise à jour et la validation des articles du panier, sans base de données. | Important pour conserver un panier sauvegardé cohérent et rejeter ses données invalides. |
| [`NotificationServiceTest.php`](tests/Service/NotificationServiceTest.php) | `NotificationService` | Vérifier l'alerte de stock nul, l'absence de doublon et la propagation des erreurs de messagerie. | Important pour envoyer des alertes correctes et rendre visibles les échecs d'envoi. |
| [`EnumConversionTest.php`](tests/Entity/EnumConversionTest.php) | `State::fromInt()` et `Priority::fromInt()` | Vérifier les conversions valides et le rejet des valeurs numériques non prises en charge. | Important pour prévenir les états et priorités invalides dans la logique métier. |

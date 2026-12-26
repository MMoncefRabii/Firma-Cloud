# Inventaire des tests PHPUnit existants

Ce document recense les fichiers de tests présents dans `tests/` et les méthodes de test qu'ils contiennent. Les méthodes sont listées sous leur nom exact dans le code.

| Catégorie | Fichier | Méthodes de test |
|---|---|---|
| Contrôleurs | [`AccessControlTest.php`](tests/Controller/AccessControlTest.php) | `testAnonymousVisitorsAreRedirectedToLogin`<br>`testCreateAdminRouteIsNotFound`<br>`testUserAndAdminRoutesRequireTheirDeclaredRoles`<br>`testAdministrativeAndUserActionsKeepTheirRoleRestrictions`<br>`testLoginAndErrorPagesArePublic`<br>`testAnonymousCheckoutReturnsStructuredUnauthorizedJson` |
| Contrôleurs | [`AccountLifecycleSecurityTest.php`](tests/Controller/AccountLifecycleSecurityTest.php) | `testAccountArchiveRejectsInvalidCsrfWithoutChangingAccount` |
| Contrôleurs | [`LandingPageControllerTest.php`](tests/Controller/LandingPageControllerTest.php) | `testIndex` |
| Contrôleurs | [`OrderCartStockTest.php`](tests/Controller/OrderCartStockTest.php) | `testAddingAnExistingProductCannotExceedAvailableStock`<br>`testAddingAnExistingProductMayReachButNotExceedAvailableStock`<br>`testCartUpdateRejectsAQuantityAboveAvailableStock`<br>`testCheckoutValidatesEveryCartLineBeforeChangingStockOrPersisting`<br>`testSuccessfulCheckoutCommitsBeforeSendingStockNotifications`<br>`testCheckoutReturnsStructuredServerErrorAndKeepsCartWhenPersistenceFails`<br>`testCheckoutReturnsUnauthorizedJsonForAnonymousBuyer` |
| Contrôleurs | [`PaymentAuthorizationTest.php`](tests/Controller/PaymentAuthorizationTest.php) | `testAnotherUsersReservationCannotStartPayment` |
| Contrôleurs | [`PrivilegeEscalationTest.php`](tests/Controller/PrivilegeEscalationTest.php) | `testRegistrationCannotGrantAdministrativeRoles` |
| Contrôleurs | [`ProjectCalculationTest.php`](tests/Controller/ProjectCalculationTest.php) | `testCompletedProjectsWithoutEndDatesAreOmittedFromCharts`<br>`testProjectProgressWithNoTasksReturnsAnEmptySeries` |
| Entités | [`CollaborateurLifecycleTest.php`](tests/Entity/CollaborateurLifecycleTest.php) | `testCreatedAtIsInitializedAndCollaboratorIsActiveByDefault`<br>`testProjectAndInvestmentAssociationsStaySynchronized` |
| Entités | [`EquipementsAvailabilityTest.php`](tests/Entity/EquipementsAvailabilityTest.php) | `testEquipmentIsAvailableWhenThereIsNoConfirmedReservationForToday`<br>`testEquipmentIsUnavailableDuringAConfirmedReservation`<br>`testReservationsOutsideTodayDoNotMakeEquipmentUnavailable` |
| Entités | [`ProjectLifecycleTest.php`](tests/Entity/ProjectLifecycleTest.php) | `testTimestampsAreInitializedAndUpdated` |
| Entités | [`ReservationsLifecycleTest.php`](tests/Entity/ReservationsLifecycleTest.php) | `testLifecycleFieldsAreInitializedAndTyped`<br>`testConfirmationAndCancellationTimestampsCanBeRecorded` |
| Entités | [`TaskAssignmentTest.php`](tests/Entity/TaskAssignmentTest.php) | `testTaskAndEmployeeAssociationsStaySynchronized`<br>`testProjectAndInfrastructureAssociationsStaySynchronized` |
| Entités | [`UserAccountLifecycleTest.php`](tests/Entity/UserAccountLifecycleTest.php) | `testProjectsCollectionIsInitializedAndMaintainsTheOwningSide`<br>`testAccountStatusTracksTheArchiveGracePeriod`<br>`testTimestampsAreInitializedAndUpdated`<br>`testOnlyActiveAccountsCanAuthenticate` |
| Événements | [`NotificationLifecycleListenerTest.php`](tests/EventListener/NotificationLifecycleListenerTest.php) | `testCreateUpdateAndDeleteOperationsNotifyTheActingUser`<br>`testSystemOperationsWithoutAnAuthenticatedUserDoNotCreateActorNotices`<br>`testZeroStockCreatesCriticalNoticeForTheProductSeller`<br>`testCartHolderGetsMediumNoticeWhenStockReachesTheirCartQuantity` |
| Formulaires | [`ProduitsTypeTest.php`](tests/Form/ProduitsTypeTest.php) | `testImageIsOptionalOnEditButStillValidated`<br>`testImageIsRequiredOnlyOnCreation` |
| Sécurité | [`OwnerVoterTest.php`](tests/Security/Voter/OwnerVoterTest.php) | `testProjectAndTaskAccessFollowsProjectOwner`<br>`testProductionAndFinancialRecordsFollowResourceOwner`<br>`testReservationAccessDistinguishesRenterAndEquipmentOwner`<br>`testAdministratorsRetainAccessAcrossOwners`<br>`testProductAndOrderCrudFollowsSellerAndBuyerOwnership` |
| Services | [`ExternalServiceHandlingTest.php`](tests/Service/ExternalServiceHandlingTest.php) | `testWeatherRequestRetriesTemporaryServerErrors`<br>`testMissingWeatherApiKeyIsReportedAsUnavailable`<br>`testMailerProcessorAddsAndValidatesSmtpTimeout`<br>`testSmtpFactoryAppliesConfiguredSocketTimeout`<br>`testStripePlaceholderKeyFailsWithoutExposingConfiguration` |
| Services | [`ProductImageProcessorTest.php`](tests/Service/ProductImageProcessorTest.php) | `testItDecodesAndReencodesAnImageWithARandomPngName`<br>`testItRejectsHtmlEvenWhenTheFilenameLooksLikeAnImage`<br>`testItRejectsUploadsLargerThanTheConfiguredLimit` |
| Twig | [`NotificationExtensionTest.php`](tests/Twig/NotificationExtensionTest.php) | `testAnonymousTwigRenderingDoesNotQueryNotifications`<br>`testPageWithExistingNotificationListDoesNotQueryRepositoryAgain`<br>`testAuthenticatedLayoutLoadsOnlyItsLatestNotificationDataOnDemand` |

## Résumé

- **19 fichiers de tests**, contenant **55 méthodes de test**.
- La méthode `testRegistrationCannotGrantAdministrativeRoles` utilise un fournisseur de données et s'exécute avec deux jeux de données : PHPUnit rapporte donc **56 cas de test**.
- `tests/bootstrap.php` configure l'environnement de test ; ce n'est pas un fichier de test.
- `ProductImageProcessorTest` ignore ses trois tests si l'extension PHP GD est absente.

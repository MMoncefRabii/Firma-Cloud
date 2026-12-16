# Mermaid Classes

This model is split into a compact overview and four domain diagrams so that the
business areas can be understood without following every association in one
crowded view.

## Cardinality legend

- `1` - exactly one required value on the displayed side
- `0..1` - zero or one optional value
- `0..*` - zero or more values

## 1. Domain overview

```mermaid
classDiagram
    direction LR

    class User
    class Ressources
    class Productions
    class Revenus
    class Depenses
    class Operation
    class Employes
    class Infrastructures
    class Maintenances
    class Project
    class Task
    class Produit
    class Commande
    class CommandeProduit
    class Equipements
    class Reservations
    class Notification
    class ResetPasswordRequest
    class Collaborateur

    User "1" --> "0..*" Ressources : resource
    User "1" --> "0..*" Employes : employee
    User "1" --> "0..*" Infrastructures : infrastructure
    User "1" --> "0..*" Project : project
    User "1" --> "0..*" Produit : catalog
    User "1" --> "0..*" Commande : purchase
    User "1" --> "0..*" Equipements : ownership
    User "1" --> "0..*" Reservations : booking
    Notification "0..*" --> "0..1" User : recipient
    User "1" --> "0..*" ResetPasswordRequest : password reset

    Ressources "1" --> "0..*" Productions
    Productions "1" --> "0..*" Revenus
    Productions "1" --> "0..*" Depenses
    Revenus "0..1" -- "0..1" Operation
    Depenses "0..1" -- "0..1" Operation

    Infrastructures "1" --> "0..*" Maintenances
    Project "1" --> "0..*" Task
    Task "0..*" --> "0..1" Employes : assigned employee

    Commande "1" --> "0..*" CommandeProduit
    Produit "1" --> "0..*" CommandeProduit

    Equipements "1" --> "0..*" Reservations
    Notification "0..*" --> "0..1" Reservations : about
```

## 2. Identity and user access

```mermaid
classDiagram
    direction LR

    class User {
        +int id
        +string email
        +string[] roles
        +string username
        +string surnameUser
        +bool is_verified
        +bool is_banned
        +bool is_online
    }

    class ResetPasswordRequest {
        +int id
        +DateTimeInterface expiresAt
        +string selector
        +string hashedToken
    }

    class Notification {
        +int id
        +string message
        +DateTimeImmutable createdAt
        +bool viewed
    }

    class Collaborateur {
        +int id
        +string nomCollaborateur
        +string prenomCollaborateur
        +string emailCollaborateur
        +string typeCollaborateur
    }

    User "1" --> "0..*" ResetPasswordRequest : owns
    User "1" --> "0..*" Notification : receives

    note for Collaborateur "No ORM association to another entity"
```

## 3. Projects and operations

```mermaid
classDiagram
    direction LR

    class Project {
        +int id
        +string name
        +float budget
        +State state
        +DateTime deadline
    }

    class Task {
        +int id
        +string name
        +State state
        +Priority priority
        +TaskType type
    }

    class Employes {
        +int id
        +string nomEmploye
        +string prenomEmploye
        +float salaire
        +string fonction
    }

    class Infrastructures {
        +int id
        +string nomInfrastructure
        +string typeInfrastructure
        +string etatInfrastructure
    }

    class Maintenances {
        +int id
        +string nomMaintenance
        +string typeMaintenance
        +float coutMaintenance
        +string etatMaintenance
    }

    class User

    User "1" --> "0..*" Project : manages
    Project "1" --> "0..*" Task : contains
    Task "0..*" --> "0..1" Employes : may be assigned
    User "1" --> "0..*" Employes : employs
    User "1" --> "0..*" Infrastructures : owns
    Infrastructures "1" --> "0..*" Maintenances : schedules
```

## 4. Resources, production, and finance

```mermaid
classDiagram
    direction LR

    class Ressources {
        +int id
        +string nomRessource
        +string typeRessource
        +string regionRessource
        +string categorieRessource
    }

    class Productions {
        +int id
        +string nomProduction
        +DateTimeInterface dateProduction
        +int quantiteProduction
        +string qualiteProduction
    }

    class Revenus {
        +int id
        +string typeRevenu
        +float montantRevenu
        +DateTimeInterface dateRevenu
    }

    class Depenses {
        +int id
        +string typeDepense
        +float montantDepense
        +DateTimeInterface dateDepense
    }

    class Operation {
        +int id
        +string moyen
        +string statut
        +string description
        +DateTimeInterface dateOperation
    }

    class User

    User "1" --> "0..*" Ressources : owns
    Ressources "1" --> "0..*" Productions : produces
    Productions "1" --> "0..*" Revenus : generates
    Productions "1" --> "0..*" Depenses : incurs
    Revenus "0..1" -- "0..1" Operation : inverse one-to-one
    Depenses "0..1" -- "0..1" Operation : inverse one-to-one
```

## 5. Products, orders, and equipment reservations

```mermaid
classDiagram
    direction LR

    class Produit {
        +int id
        +string nomProduit
        +string categorieCommande
        +float prixUnitaire
        +int quantiteProduit
    }

    class Commande {
        +int id
        +string etatCommande
        +DateTimeInterface dateCommande
        +string adresseCommande
        +string modePaiement
    }

    class CommandeProduit {
        +int id
        +int quantiteCommandeProduit
        +float prixCommandeProduit
    }

    class Equipements {
        +int id
        +string name
        +float pricePerDay
        +bool isAvailable
        +string etat
    }

    class Reservations {
        +int id
        +DateTimeInterface date_debut
        +DateTimeInterface date_fin
        +float prix_total
        +string status
    }

    class Notification {
        +int id
        +string message
        +bool viewed
    }

    class User

    User "1" --> "0..*" Produit : sells
    User "1" --> "0..*" Commande : places
    Commande "1" --> "0..*" CommandeProduit : contains
    Produit "1" --> "0..*" CommandeProduit : is ordered as

    User "1" --> "0..*" Equipements : owns
    User "1" --> "0..*" Reservations : makes
    Equipements "1" --> "0..*" Reservations : is reserved through
    Reservations "1" --> "0..*" Notification : creates
```

## Relationship notes

- `User` is the principal owner for resources, employees, infrastructure,
  projects, products, orders, equipment, reservations, and notifications.
- `Project.tasks` and `Employes.tasks` are both collections: a project owns
  many tasks, while an employee may optionally be assigned to each task.
- `CommandeProduit` is the required association entity between `Commande` and
  `Produit`; it stores quantity and unit price.
- `Revenus.operation` and `Depenses.operation` are the inverse optional sides
  of two independent one-to-one associations. `Operation.idRevenu` and
  `Operation.idDepense` are the owning sides and are optional.
- `ResetPasswordRequest` has a unidirectional many-to-one association to `User`.
- `Collaborateur` has no ORM association to another entity.
- All collection sides are initialized as empty Doctrine collections.

## 6. Relationship and data-model quality report

### Overall assessment

The model is generally coherent: ownership is explicit, the required foreign
keys match the central workflows, and `CommandeProduit` correctly separates
an order from a product while preserving quantity and price. The main quality
risks are optional associations that are not validated by a business rule,
one incomplete inverse collection implementation, and a few relationships
that need stronger domain semantics.

| Area | Rating | Finding |
|---|---|---|
| Cardinality | Medium quality | Most required/optional multiplicities match Doctrine mappings, but several collection and one-to-one rules should be enforced by validation or database constraints. |
| Redundant associations | Low risk | `Notification.user` is derived from `Reservations.user` but is useful as a direct recipient. It is not redundant when notifications may exist without a reservation. |
| Fan trap | Low risk | No classic fan trap is visible in the entity structure, but reporting through `Commande -> CommandeProduit -> Produit` or `Ressources -> Productions -> Revenus/Depenses` can multiply rows if both branches are joined. |
| Chasm trap | Low risk | The independent revenue and expense branches do not form a single mandatory chain, so validation should use outer joins when reporting a production with one or both kinds. |
| Missing association class | Good | `CommandeProduit` is the missing-association-class pattern implemented correctly for order lines. |
| Wrong composition | Mostly good | Project-to-task, infrastructure-to-maintenance, and resource-to-production use required ownership and cascade/orphan behavior appropriately. |
| Wrong inheritance | No issue found | The project uses enum types for state, priority, and task type; there is no inappropriate subclass hierarchy. |
| Attribute completeness | Medium quality | Core business attributes exist, but lifecycle and audit attributes are incomplete or inconsistent across entities. |

### Cardinality findings

1. **Required owner relations are mostly correct.**
   `Project.user`, `Task.project`, `Commande.idAcheteur`,
   `CommandeProduit.idCommande`, `CommandeProduit.idProduit`,
   `Ressources.idUser`, `Productions.ressource`, `Revenus.idProduction`,
   `Depenses.idProduction`, `Maintenances.infrastructure`,
   `Equipements.idUserP`, and `Reservations.user/equipement` are marked
   `nullable: false`.

2. **Task assignment is optional and many tasks may have the same employee.**
   [Task.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/Task.php>)
   makes `employe` optional, so the correct relation is
   `Task 0..* --> 0..1 Employes`.

3. **Operation-to-revenue/expense is optional but lacks an exclusive rule.**
   [Operation.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/Operation.php>)
   may currently reference neither, one, or both sides because both foreign
   keys are nullable and no XOR validation is present. A business rule should
   require exactly one of `idRevenu` or `idDepense`.

4. **Notification is more optional than the diagram originally suggested.**
   [Notification.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/Notification.php>)
   does not mark either `user` or `reservation` as non-null. The associations
   should therefore be shown as `0..1` on the notification owner/subject side.

5. **Reset-password requests are correctly required.**
   [ResetPasswordRequest.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/ResetPasswordRequest.php>)
   uses `JoinColumn(nullable: false)`. It is many requests to one user.

### Relationship findings

1. **Missing project collection initialization:** 
   [User.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/User.php>)
   declares `$projects` but the constructor does not initialize it or expose
   `getProjects/addProject/removeProject` methods. This can break Doctrine
   collection behavior and makes the inverse side incomplete.

2. **Notification has both direct and indirect recipients.**
   `Notification.user` and `Notification.reservation` are independent optional
   links. For clarity, enforce that a notification with a reservation also
   belongs to the reservation's user, or remove `Notification.user` and derive
   the recipient from the reservation.

3. **Collaborateur is isolated.**
   [Collaborateur.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/Collaborateur.php>)
   has no relationship to `User`, `Project`, `Employes`, or any investor,
   maintenance, or expert workflow. It may be intentionally a standalone
   contact directory, but that must be confirmed against the business role.

4. **There is no evidence of wrong inheritance or composition.**
   State, priority, and task type are backed enums rather than entity
   subclasses. Required ownership and cascade/orphan removal make
   project/task and infrastructure/maintenance reasonable lifecycle
   compositions.

### Missing or incomplete attributes

| Entity | Current attributes | Recommended additions or corrections |
|---|---|---|
| User | Identity, verification, ban/archive, profile, and role fields | Initialize and complete the `projects` inverse collection; consider `createdAt`, `updatedAt`, and a dedicated account-status field instead of separate booleans. |
| Project | Name, budget, dates, state, description | Add explicit `createdAt`, `updatedAt`, and possibly actual-cost or completion-percentage fields if reporting is required. |
| Task | Name, description, state, priority, type, dates | Add `estimatedHours`, `actualHours`, and `assignee` timestamps or assignment history if task reassignment must be audited. |
| Ressources | Name, image, type, region, state, age, category | Add `quantity`, `unit`, `cost`, and acquisition date if resources are inventory-managed rather than merely listed. |
| Productions | Name, date, quantity, quality, type | Add `status`, `cost`, and `createdAt/updatedAt`; quantities should also record the unit. |
| Operation | Payment method, status, description, date | Exactly one of revenue or expense should be required. Add a unique operation reference and payment-reference field. |
| Reservations | Start/end dates, total price, status | Add `createdAt`, `confirmedAt`, `cancelledAt`, a typed status enum, and an overlap constraint for confirmed bookings. |
| Equipements | Name, description, daily price, availability, state, location, image | Replace the derived availability boolean with a status/calculated availability or keep a synchronization rule to prevent inconsistency. |
| Maintenances | Name, type, date, description, state, cost | Add `scheduledDate`, `completedAt`, `technician`, and `nextMaintenanceDate` if preventive maintenance is a requirement. |
| Notification | Message, creation time, viewed | Add `type`, `channel`, `readAt`, and a required recipient policy. |
| Commande | State, date, address, payment mode | Add `reference`, `totalAmount`, `createdAt`, and a typed order-status enum. |
| CommandeProduit | Quantity and unit price | Add a unique constraint on `(idCommande, idProduit)` and preserve the line product snapshot/name as needed for historical reporting. |
| Collaborateur | Contact details and partner type | Add lifecycle fields such as `createdAt`, `active`, and the intended relations to projects, investments, or maintenance. |
| ResetPasswordRequest | ID plus inherited reset-password fields | The `expiresAt`, `selector`, and `hashedToken` fields come from the Symfony trait and should not be defined again manually. |

The `MontantRevenu` and `MontantDepense` names in the original diagram are
normalized in the report to the actual PHP properties `montantRevenu` and
`montantDepense`.

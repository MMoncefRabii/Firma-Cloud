# Mermaid Classes v3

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
    class CartItem
    class ResetPasswordRequest
    class Collaborateur
    class Investment

    User "1" --> "0..*" Ressources : resource
    User "1" --> "0..*" Employes : employee
    User "1" --> "0..*" Infrastructures : infrastructure
    User "1" --> "0..*" Project : project
    User "1" --> "0..*" Produit : catalog
    User "1" --> "0..*" CartItem : cart items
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
    Produit "1" --> "0..*" CartItem : appears in carts

    Equipements "1" --> "0..*" Reservations
    Notification "0..*" --> "0..1" Reservations : about
    Notification "0..*" --> "0..1" Produit : about
    Project "0..*" -- "0..*" Collaborateur : has partners
    Collaborateur "0..*" -- "0..*" Investment : participates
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
        +string eventType
        +string category
        +string severity
    }

    class CartItem {
        +int id
        +int quantity
        +bool lowStockNotified
    }

    class Collaborateur {
        +int id
        +string nomCollaborateur
        +string prenomCollaborateur
        +string emailCollaborateur
        +string typeCollaborateur
        +DateTimeImmutable createdAt
        +bool active
    }

    User "1" --> "0..*" ResetPasswordRequest : owns
    User "1" --> "0..*" Notification : receives
    Collaborateur "0..*" -- "0..*" Project : collaborates on
    Collaborateur "0..*" -- "0..*" Investment : participates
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
    class Collaborateur

    User "1" --> "0..*" Project : manages
    Project "0..*" -- "0..*" Collaborateur : has partners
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

    class Investment {
        +int id
        +string name
        +float amount
        +DateTimeInterface investmentDate
        +string description
        +DateTimeImmutable createdAt
    }

    class User
    class Collaborateur

    User "1" --> "0..*" Ressources : owns
    Ressources "1" --> "0..*" Productions : produces
    Productions "1" --> "0..*" Revenus : generates
    Productions "1" --> "0..*" Depenses : incurs
    Revenus "0..1" -- "0..1" Operation : inverse one-to-one
    Depenses "0..1" -- "0..1" Operation : inverse one-to-one
    Collaborateur "0..*" -- "0..*" Investment : participates
```

## 5. Products, orders, and equipment reservations

```mermaid
classDiagram
    direction LR

    class Produit {
        +int id
        +string nomProduit
        +string descriptionProduit
        +string categorieCommande
        +float prixUnitaire
        +int quantiteProduit
        +bool stockZeroNotified
        +string uniteQuantiteCommande
        +string image
        +bool isOutOfStock()
        +bool isAvailable()
        +void reduceStock(int quantity)
        +void restock(int quantity)
    }

    class Commande {
        +int id
        +string etatCommande
        +DateTimeInterface dateCommande
        +string adresseCommande
        +string modePaiement
        +addCommandeProduit(CommandeProduit)
        +removeCommandeProduit(CommandeProduit)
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
        +string eventType
        +string category
        +string severity
    }

    class CartItem {
        +int id
        +int quantity
        +bool lowStockNotified
    }

    class User

    User "1" --> "0..*" Produit : sells
    User "1" --> "0..*" Commande : places
    Commande "1" --> "0..*" CommandeProduit : contains
    Produit "1" --> "0..*" CommandeProduit : is ordered as

    User "1" --> "0..*" Equipements : owns
    User "1" --> "0..*" Reservations : makes
    Equipements "1" --> "0..*" Reservations : is reserved through
    Notification "0..*" --> "0..1" Reservations : about
    Notification "0..*" --> "0..1" Produit : stock event
    User "1" --> "0..*" CartItem : tracks
    Produit "1" --> "0..*" CartItem : appears in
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
- `Collaborateur` participates in projects and investments through many-to-many
  associations. Maintenance records are intentionally not linked to collaborators.
- `Investment` stores the investment amount, date, and description; its
  collaborator association is many-to-many.
- All collection sides are initialized as empty Doctrine collections.

### Product, order, and order-line description

- `Produit` is the sellable catalog item. `idVendeur` identifies the `User`
  who owns the product. A product stores its name, description, category,
  unit price, available quantity, quantity unit, and image.
- `Commande` is the buyer's purchase record. `idAcheteur` identifies the
  `User` who placed it. It stores the state, order date, delivery address,
  and payment mode. Its `commandeProduits` collection contains the ordered
  lines.
- `CommandeProduit` is the required association entity that resolves the
  many-to-many relationship between `Commande` and `Produit`. It holds
  `idCommande`, `idProduit`, `quantiteCommandeProduit`, and
  `prixCommandeProduit`.
- One `Commande` can contain many `CommandeProduit` lines, and one `Produit`
  can appear in many order lines. Both foreign keys are required.
- In the current checkout implementation, `prixCommandeProduit` receives the
  line total (`unit price * quantity`), while `Produit.prixUnitaire` is
  maintained separately. A future historical model should instead store the
  unit price snapshot and product name on the order line.

#### Complete product-to-order workflow

1. A buyer opens a product and sends an add-to-cart request.
2. `ProduitsController` loads the `Produit`, validates the requested quantity,
   and stores the product snapshot and quantity in the session cart.
3. The buyer may update or remove cart lines. Cart quantities are checked
   against current product stock before the session cart is changed.
4. Checkout sends the payment method and reads the session cart.
5. `CommandesController` requires an authenticated `User`, rejects an empty
   cart, and loads every product again from the database.
6. For each cart line, it validates the stock, creates a `CommandeProduit`
   line, reduces `Produit.quantiteProduit`, and links the line to both the
   order and product.
7. The controller saves the `Commande`, all `CommandeProduit` lines, and the
   updated stock in one Doctrine flush. If stock reaches zero, it sends the
   seller a stock-alert notification.
8. After success, the session cart is cleared. On failure, no order-success
   response is returned and the cart remains available to the buyer.

```mermaid
sequenceDiagram
    autonumber
    actor Buyer
    participant UI as Product and cart pages
    participant PC as ProduitsController
    participant CC as CommandesController
    participant Session
    participant DB as Database
    participant NS as Notification service

    Buyer->>UI: Open product
    Buyer->>UI: Add quantity to cart
    UI->>PC: POST /ajouter-au-panier
    PC->>DB: Load Produit
    DB-->>PC: Return product and stock
    PC->>PC: Validate quantity and stock
    alt Quantity is invalid or unavailable
        PC-->>UI: Return cart error
    else Quantity is valid
        PC->>Session: Store or update cart line
        Session-->>PC: Confirm cart update
        PC-->>UI: Return updated cart
    end

    opt Buyer changes the cart
        Buyer->>UI: Update or remove a cart line
        UI->>PC: POST update or remove cart route
        PC->>DB: Load Produit for quantity check
        DB-->>PC: Return product stock
        PC->>Session: Update or remove cart line
        Session-->>PC: Confirm cart change
        PC-->>UI: Return updated cart
    end

    Buyer->>UI: Confirm checkout and payment method
    UI->>CC: POST /commander
    CC->>Session: Read session cart
    Session-->>CC: Return cart items
    CC->>CC: Require authenticated User
    alt User is not logged in or cart is empty
        CC-->>UI: Return authentication or empty-cart error
    else Cart is valid
        CC->>CC: Create Commande with buyer, date, address, state, and payment
        loop For each cart line
            CC->>DB: Load current Produit
            DB-->>CC: Return product
            CC->>CC: Validate requested quantity against stock
            alt Requested quantity is unavailable
                CC-->>UI: Return insufficient-stock error
            else Quantity is available
                CC->>CC: Create CommandeProduit line
                CC->>CC: Set quantity and line total
                CC->>CC: Reduce Produit stock
                opt Produit stock reaches zero
                    CC->>NS: Send stock-alert notification to seller
                    NS-->>CC: Confirm notification
                end
            end
        end
        CC->>DB: Persist Commande and all CommandeProduit lines
        CC->>DB: Flush updated product stock
        DB-->>CC: Confirm transaction saved
        CC->>Session: Clear session cart
        CC-->>UI: Return order success
    end
```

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

3. **Collaborator and investment associations are explicit.**
   [Collaborateur.php](</C:/Users/MSI/Desktop/firmaGit/Firma-Cloud/src/Entity/Collaborateur.php>)
   relates collaborators to projects and investments as requested. Maintenance
   assignments remain independent of collaborator contacts.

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
| Collaborateur | Contact details, partner type, lifecycle fields, projects, and investments | Lifecycle and many-to-many project/investment associations are implemented. No maintenance association is intended. |
| Investment | Name, amount, date, description, creation time, collaborators | The many-to-many collaborator relation and investment CRUD are implemented. |
| ResetPasswordRequest | ID plus inherited reset-password fields | The `expiresAt`, `selector`, and `hashedToken` fields come from the Symfony trait and should not be defined again manually. |

The `MontantRevenu` and `MontantDepense` names in the original diagram are
normalized in the report to the actual PHP properties `montantRevenu` and
`montantDepense`.

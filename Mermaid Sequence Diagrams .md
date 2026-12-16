# Mermaid Sequence Diagrams

## User, Project, and Task creation

### Relationship analysis

- A `User` owns zero or more `Project` records through `Project.user`.
- A `Project` contains zero or more `Task` records through `Task.project`.
- Every task must belong to exactly one project (`Task.project` is non-nullable).
- The task-creation endpoint also assigns an employee. Although the entity
  association is nullable, this endpoint requires an employee ID in its request.
- The task is authorized through its project: the owner voter resolves a task's
  owner as `task.project.user`.

### Add a task to a project

```mermaid
%%{init: {"theme": "dark", "themeVariables": {"background": "#0B0F14", "primaryColor": "#F8FAFC", "primaryTextColor": "#111827", "primaryBorderColor": "#FFD166", "lineColor": "#F8FAFC", "actorBkg": "#F8FAFC", "actorBorder": "#FFD166", "actorTextColor": "#111827", "actorLineColor": "#FFD166", "signalColor": "#FFFFFF", "signalTextColor": "#FFFFFF", "labelBoxBkgColor": "#FFD166", "labelBoxBorderColor": "#FFF3BF", "labelTextColor": "#111827", "loopTextColor": "#FFFFFF", "activationBkgColor": "#334155", "activationBorderColor": "#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor U as User
    participant UI as Project screen
    participant TC as Task endpoint
    participant PR as Project repository
    participant ER as Employee repository
    participant OV as Ownership check
    participant DB as Database

    U->>UI: Submit task details and employee
    UI->>TC: Send task creation request
    activate TC

    TC->>TC: Verify login and validate request
    TC->>ER: Find selected employee
    ER->>DB: Read employee
    DB-->>ER: Return employee
    ER-->>TC: Return employee
    TC->>PR: Find selected project
    PR->>DB: Read project
    DB-->>PR: Return project
    PR-->>TC: Return project
    TC->>OV: Check project and employee ownership
    OV->>OV: Compare both records with logged-in user
    OV-->>TC: Confirm ownership
    TC->>TC: Build task with PENDING state
    TC->>TC: Link task to project and employee
    TC->>DB: Save task
    DB-->>TC: Confirm task saved
    TC-->>UI: Return task created
    UI-->>U: Show success message

    deactivate TC
```

Invalid requests return **400**, missing project or employee records return
**404**, and failed ownership checks return **403**.

## Other entity creation sequences

These diagrams cover the application's create and add endpoints, including
automatic related records created during a workflow. The VS Code Markdown
preview applies its built-in light or dark Mermaid theme automatically.

### Register a user account

Creates a `User` through `UserController::register`.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor Guest
    participant UI as Registration page
    participant UC as User controller
    participant DB as Database
    participant PH as Password hasher
    Guest->>UI: Enter account details and submit
    UI->>UC: Send registration form
    UC->>UC: Check CSRF fields role and password rules
    UC->>DB: Check whether email already exists
    DB-->>UC: Return email lookup
    alt Invalid data or email already used
        UC-->>UI: Show validation errors
    else Registration data is valid
        UC->>PH: Hash password
        PH-->>UC: Return password hash
        UC->>DB: Save new User
        DB-->>UC: Confirm account created
        UC-->>Guest: Sign in and redirect to home
    end
```

### Add a project

Creates a `Project` owned by the authenticated user through
`ProjectController::new`.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Project screen
    participant PC as Project controller
    participant DB as Database
    User->>UI: Enter project details
    UI->>PC: Send project JSON
    PC->>PC: Require login and validate fields
    alt User is not logged in or data is invalid
        PC-->>UI: Return access or validation error
    else Request is valid
        PC->>PC: Set dates and PENDING state
        PC->>PC: Link project to current User
        PC->>DB: Save Project
        DB-->>PC: Confirm project created
        PC-->>UI: Return success response
    end
```

### Add an employee

Creates an `Employes` record owned by the authenticated user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Employee form
    participant EC as Employee controller
    participant DB as Database
    User->>UI: Enter employee details and optional image
    UI->>EC: Submit employee form
    EC->>EC: Require login and link current User
    EC->>EC: Validate form and process optional image
    alt Form is invalid
        EC-->>UI: Show form errors
    else Form is valid
        EC->>DB: Save Employes
        DB-->>EC: Confirm employee created
        EC-->>UI: Show success and employee list
    end
```

### Add a resource

Creates a `Ressources` record owned by the authenticated user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Resource form
    participant RC as Resource controller
    participant DB as Database
    User->>UI: Enter resource details and optional image
    UI->>RC: Submit resource form
    RC->>RC: Require login and link current User
    RC->>RC: Validate form and process optional image
    alt Form is invalid
        RC-->>UI: Show form errors
    else Form is valid
        RC->>DB: Save Ressources
        DB-->>RC: Confirm resource created
        RC-->>UI: Show list for resource type
    end
```

### Add a production

Creates a `Productions` record linked to a resource owned by the current user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Production form
    participant PC as Production controller
    participant OV as Ownership check
    participant DB as Database
    User->>UI: Enter production details and select resource
    UI->>PC: Submit production form
    PC->>PC: Require login and validate form
    PC->>OV: Check ownership of selected resource
    OV-->>PC: Return authorization result
    alt Form is invalid or resource is not owned
        PC-->>UI: Show errors or deny access
    else Form is valid and authorized
        PC->>DB: Save Productions
        DB-->>PC: Confirm production created
        PC-->>UI: Redirect to production list
    end
```

### Add a product to the catalog

Creates a `Produit` record owned by the authenticated seller. An uploaded image
is used when present; otherwise the controller assigns a default image.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor Seller
    participant UI as Product form
    participant PC as Product controller
    participant DB as Database
    Seller->>UI: Enter product details and optional image
    UI->>PC: Submit product form
    PC->>PC: Require login and link current User as seller
    PC->>PC: Validate form and set image or default image
    alt Form is invalid
        PC-->>UI: Show validation errors
    else Form is valid
        PC->>DB: Save Produit
        DB-->>PC: Confirm product created
        PC-->>UI: Redirect to product page
    end
```

### Create a product from a production

This second product-creation path derives the seller and category from an
existing `Productions` record.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Production page
    participant PC as Product controller
    participant PR as Production repository
    participant OV as Ownership check
    participant DB as Database
    User->>UI: Choose add product from production
    UI->>PC: Open product form for production
    PC->>PR: Find selected production
    PR-->>PC: Return production
    PC->>OV: Check production ownership
    OV-->>PC: Return authorization result
    PC->>PC: Set product seller and category from resource
    User->>UI: Enter remaining product details
    UI->>PC: Submit product form
    PC->>PC: Validate form
    alt Form is valid
        PC->>DB: Save Produit
        DB-->>PC: Confirm product created
        PC-->>UI: Redirect to product page
    else Form is invalid
        PC-->>UI: Show form errors
    end
```

### Add equipment

Creates an `Equipements` record owned by the authenticated user. Image upload
failure prevents saving.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Equipment form
    participant EC as Equipment controller
    participant DB as Database
    User->>UI: Enter equipment details and choose image
    UI->>EC: Submit equipment form
    EC->>EC: Require login and validate form
    EC->>EC: Set current User as equipment owner
    EC->>EC: Upload image
    alt Form invalid or image upload fails
        EC-->>UI: Show errors and do not save
    else Form and image are valid
        EC->>DB: Save Equipements
        DB-->>EC: Confirm equipment created
        EC-->>UI: Show success message
    end
```

### Add infrastructure

Creates an `Infrastructures` record owned by the authenticated user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Infrastructure form
    participant IC as Infrastructure controller
    participant DB as Database
    User->>UI: Enter infrastructure details
    UI->>IC: Submit infrastructure form
    IC->>IC: Require login and link current User
    IC->>IC: Validate form
    alt User is not logged in or form is invalid
        IC-->>UI: Return access or validation error
    else User is logged in and form is valid
        IC->>DB: Save Infrastructures
        DB-->>IC: Confirm infrastructure created
        IC-->>UI: Show success message
    end
```

### Add a maintenance record

Creates a `Maintenances` record for an owned infrastructure. The infrastructure
ID is supplied in the page query.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Infrastructure page
    participant MC as Maintenance controller
    participant DB as Database
    participant OV as Ownership check
    User->>UI: Choose add maintenance
    UI->>MC: Open form with infrastructure ID
    MC->>MC: Require login and read infrastructure ID
    MC->>DB: Find infrastructure
    DB-->>MC: Return infrastructure
    MC->>OV: Check infrastructure owner
    OV-->>MC: Return authorization result
    alt Infrastructure is missing or not owned
        MC-->>UI: Return not found or access denied
    else Infrastructure is owned
        MC-->>UI: Show maintenance form
        User->>UI: Enter maintenance details
        UI->>MC: Submit form
        MC->>MC: Validate form and set date if missing
        alt Form is invalid
            MC-->>UI: Show validation errors
        else Form is valid
            MC->>MC: Mark infrastructure as under maintenance
            MC->>DB: Save maintenance and infrastructure update
            DB-->>MC: Confirm maintenance created
            MC-->>UI: Redirect to maintenance list
        end
    end
```

### Add a reservation

Creates a `Reservations` record and, when the equipment has an owner, a related
`Notification`.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Equipment page
    participant RC as Reservation controller
    participant DB as Database
    User->>UI: Choose equipment and reservation dates
    UI->>RC: Submit reservation form
    RC->>RC: Require login and link User and Equipements
    RC->>RC: Validate dates and reservation form
    RC->>DB: Check for date conflicts
    DB-->>RC: Return matching reservations
    alt Dates conflict
        RC-->>UI: Show next available date
    else Dates are available
        RC->>RC: Calculate price and set pending status
        RC->>RC: Prepare Reservations for persistence
        opt Equipment has an owner
            RC->>RC: Prepare owner Notification
        end
        RC->>DB: Flush reservation and notification
        DB-->>RC: Confirm records created
        RC-->>UI: Redirect to reservations
    end
```

### Add an expense

Creates a `Depenses` record associated with a production owned by the current
user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Expense form
    participant DC as Expense controller
    participant OV as Ownership check
    participant DB as Database
    User->>UI: Enter expense details and select production
    UI->>DC: Submit expense form
    DC->>DC: Require login and validate form
    DC->>OV: Check selected production owner
    OV-->>DC: Return authorization result
    alt Form is invalid or production is not owned
        DC-->>UI: Show errors or deny access
    else Form is valid and authorized
        DC->>DB: Save Depenses
        DB-->>DC: Confirm expense created
        DC-->>UI: Redirect to expense form
    end
```

### Add income

Creates a `Revenus` record associated with a production owned by the current
user.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Income form
    participant RC as Income controller
    participant OV as Ownership check
    participant DB as Database
    User->>UI: Enter income details and select production
    UI->>RC: Submit income form
    RC->>RC: Require login and validate form
    RC->>OV: Check selected production owner
    OV-->>RC: Return authorization result
    alt Form is invalid or production is not owned
        RC-->>UI: Show errors or deny access
    else Form is valid and authorized
        RC->>DB: Save Revenus
        DB-->>RC: Confirm income created
        RC-->>UI: Redirect to income form
    end
```

### Add a payment operation

Creates an `Operation` linked to an owned `Revenus` record, a `Depenses` record,
or both. At least one link is required by the controller.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Operation form
    participant OC as Operation controller
    participant OV as Ownership check
    participant DB as Database
    User->>UI: Enter operation details and select income or expense
    UI->>OC: Submit operation form
    OC->>OC: Require login and validate form
    alt No income or expense selected
        OC-->>UI: Show required link error
    else Related record selected
        OC->>OV: Check selected record owner
        OV-->>OC: Return authorization result
        OC->>OC: Copy date from selected income or expense
        OC->>DB: Save Operation
        DB-->>OC: Confirm operation created
        OC-->>UI: Redirect to operation form
    end
```

### Add a collaborator

Creates a `Collaborateur` record. The form may include an uploaded image.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Collaborator form
    participant CC as Collaborator controller
    participant DB as Database
    User->>UI: Enter collaborator details and optional image
    UI->>CC: Submit collaborator form
    CC->>CC: Validate form and upload image when present
    alt Form invalid or image upload fails
        CC-->>UI: Show errors or return to form
    else Form is valid
        CC->>DB: Save Collaborateur
        DB-->>CC: Confirm collaborator created
        CC-->>UI: Redirect to collaborator list
    end
```

### Request a password reset

The Symfony reset-password helper creates a `ResetPasswordRequest` when the
email belongs to an existing account. Unknown addresses receive the same
confirmation redirect.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Password reset page
    participant RPC as Reset controller
    participant DB as Database
    participant RH as Reset helper
    participant Mail as Mailer
    User->>UI: Submit account email
    UI->>RPC: Send reset request
    RPC->>RPC: Validate form
    RPC->>DB: Find User by email
    DB-->>RPC: Return matching User or no result
    alt No matching user
        RPC-->>UI: Show generic confirmation
    else User exists
        RPC->>RH: Generate reset token
        RH->>DB: Save ResetPasswordRequest
        DB-->>RH: Confirm reset request created
        RH-->>RPC: Return reset token
        RPC->>Mail: Send reset email
        Mail-->>RPC: Confirm email sent
        RPC-->>UI: Show generic confirmation
    end
```

### Place an order

Checkout creates a `Commande` and one `CommandeProduit` per valid cart item.
Product stock is decreased; the seller receives an email when stock reaches zero.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor Buyer
    participant UI as Cart page
    participant CC as Checkout controller
    participant Session
    participant DB as Database
    participant NS as Notification service
    Buyer->>UI: Confirm cart and payment method
    UI->>CC: Send checkout request
    CC->>Session: Read cart
    Session-->>CC: Return cart items
    CC->>CC: Require login and check cart is not empty
    CC->>DB: Load products and check stock
    DB-->>CC: Return product records
    alt Cart empty or stock is insufficient
        CC-->>UI: Return checkout error
    else Cart items are available
        CC->>CC: Create Commande for current Buyer
        loop For each cart item
            CC->>CC: Create CommandeProduit line
            CC->>CC: Reduce product stock
            opt Product stock reaches zero
                CC->>NS: Send stock alert email to seller
            end
        end
        CC->>DB: Save order lines order and stock
        DB-->>CC: Confirm checkout saved
        CC->>Session: Clear cart
        CC-->>UI: Return order success
    end
```

### Entities without a standalone add endpoint

- `CommandeProduit` is created as part of **Place an order** above.
- `Notification` is created automatically during reservation creation and by
  reservation status or equipment changes. These are not standalone add forms.
- Checkout's low-stock alert is an email and does not create a `Notification`.
- Password reset requests are helper-managed rather than created directly by a
  controller form, and are included above because they are persisted entities.

### Persistence and ownership notes

- `Task.project` is the owning side of the Project–Task association, so setting
  this relation is what writes the required project foreign key.
- The project's owner is stored in `Project.user`; task ownership checks follow
  `Task.project.user`.
- `User.projects` is declared as the inverse collection, but it is not
  initialized in `User`'s constructor. The mapping exists, but code relying on
  that collection should account for this implementation detail.

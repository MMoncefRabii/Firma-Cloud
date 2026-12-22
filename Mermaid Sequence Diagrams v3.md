# Mermaid Sequence Diagrams v3

## Project, Infrastructure, and Task creation

### Relationship analysis

- A `User` owns zero or more `Project` records through `Project.user`.
- A project may select zero or one existing `Infrastructures` record.
- An infrastructure marked reusable may be selected by multiple projects;
  an exclusive infrastructure may be selected by at most one project.
- A `Project` contains zero or more `Task` records through `Task.project`.
- A task may have multiple employees through the `task_employe` join table.
- A task of type `MAINTENANCE` requires a project infrastructure and at least
  one employee. Employee assignment is optional for other task types.

### Create a project and add a task

```mermaid
%%{init: {"theme": "dark", "themeVariables": {"background": "#0B0F14", "primaryColor": "#F8FAFC", "primaryTextColor": "#111827", "primaryBorderColor": "#FFD166", "lineColor": "#F8FAFC", "actorBkg": "#F8FAFC", "actorBorder": "#FFD166", "actorTextColor": "#111827", "actorLineColor": "#FFD166", "signalColor": "#FFFFFF", "signalTextColor": "#FFFFFF", "labelBoxBkgColor": "#FFD166", "labelBoxBorderColor": "#FFF3BF", "labelTextColor": "#111827", "loopTextColor": "#FFFFFF", "activationBkgColor": "#334155", "activationBorderColor": "#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor U as User
    participant UI as Project screen
    participant PC as Project endpoint
    participant IR as Infrastructure repository
    participant TC as Task endpoint
    participant PR as Project repository
    participant ER as Employee repository
    participant OV as Ownership check
    participant DB as Database

    U->>UI: Enter project details and optionally choose infrastructure
    UI->>PC: Send project JSON (infrastructureId may be empty)
    activate PC
    PC->>PC: Verify login and validate project data
    opt Infrastructure selected
        PC->>IR: Find infrastructure owned by current user
        IR->>DB: Read infrastructure
        DB-->>IR: Return infrastructure and reusable setting
        IR-->>PC: Return infrastructure
        PC->>OV: Check infrastructure ownership
        OV-->>PC: Confirm ownership
        alt Infrastructure is reusable
            PC->>PC: Allow project assignment
        else Infrastructure is exclusive
            PC->>DB: Check whether another project already uses it
            DB-->>PC: Return assignment availability
            alt Already assigned
                PC-->>UI: Return validation error
            else Available
                PC->>PC: Assign infrastructure to project
            end
        end
    end
    PC->>DB: Save project (infrastructure optional)
    DB-->>PC: Confirm project saved
    PC-->>UI: Return project created
    deactivate PC

    U->>UI: Create task; choose type and zero or more employees
    UI->>TC: Send task data, project ID, and employee IDs
    activate TC
    TC->>PR: Find selected project
    PR->>DB: Read project and infrastructure
    DB-->>PR: Return project
    PR-->>TC: Return project
    TC->>ER: Resolve selected employees
    ER->>DB: Read employees
    DB-->>ER: Return employees
    ER-->>TC: Return employees
    TC->>OV: Check project and employee ownership
    OV-->>TC: Confirm ownership
    alt Task type is MAINTENANCE
        TC->>TC: Require project infrastructure and at least one employee
        alt Either requirement is missing
            TC-->>UI: Return validation error
        else Requirements are met
            TC->>TC: Link task to project and selected employees
            TC->>DB: Save task and employee links
            DB-->>TC: Confirm task saved
            TC-->>UI: Return task created
        end
    else Task type is not MAINTENANCE
        TC->>TC: Employee assignment is optional
        TC->>TC: Link task to project and selected employees
        TC->>DB: Save task and employee links
        DB-->>TC: Confirm task saved
        TC-->>UI: Return task created
    end
    deactivate TC
    UI-->>U: Show result
```

Invalid selections and missing maintenance requirements return **400**; missing
projects return **404**, and failed ownership checks return **403**.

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

Creates a `Project` owned by the authenticated user. Infrastructure selection
is optional and follows the reusable/exclusive rule above.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor User
    participant UI as Project screen
    participant PC as Project controller
    participant DB as Database
    User->>UI: Enter project details and optionally select infrastructure
    UI->>PC: Send project JSON with optional infrastructureId
    PC->>PC: Require login and validate project data
    opt Infrastructure selected
        PC->>DB: Verify infrastructure belongs to current user
        alt Infrastructure is exclusive and already assigned
            PC-->>UI: Return validation error
        else Infrastructure is reusable or available
            PC->>PC: Associate infrastructure with project
        end
    end
    PC->>PC: Set dates, PENDING state, and owner
    PC->>DB: Save Project
    DB-->>PC: Confirm project created
    PC-->>UI: Return success response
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
Authenticated cart rows are mirrored in `CartItem`. Checkout locks product
rows in ascending product-ID order, checks every requested quantity before
changing stock, and saves the order, seller purchase notices, stock changes,
and cart cleanup in one transaction. The on-flush listener creates actor CRUD
notices and threshold notices for cart holders. If stock reaches zero, the
seller receives a critical in-app notice and the existing alert email is sent
after the transaction commits. If checkout fails, the session cart is retained.

```mermaid
%%{init: {"theme":"dark","themeVariables":{"background":"#0B0F14","primaryColor":"#F8FAFC","primaryTextColor":"#111827","primaryBorderColor":"#FFD166","lineColor":"#F8FAFC","actorBkg":"#F8FAFC","actorBorder":"#FFD166","actorTextColor":"#111827","actorLineColor":"#FFD166","signalColor":"#FFFFFF","signalTextColor":"#FFFFFF","labelBoxBkgColor":"#FFD166","labelBoxBorderColor":"#FFF3BF","labelTextColor":"#111827","loopTextColor":"#FFFFFF","activationBkgColor":"#334155","activationBorderColor":"#FFD166"}}}%%
sequenceDiagram
    autonumber
    actor Buyer
    participant UI as Cart page
    participant CC as Checkout controller
    participant Session
    participant DB as Database
    participant NL as Notification lifecycle listener
    participant NS as Notification service
    Buyer->>UI: Confirm cart and payment method
    UI->>CC: Send checkout request
    CC->>Session: Read cart
    Session-->>CC: Return cart items
    CC->>CC: Validate buyer, address, payment, and cart quantities
    alt Buyer is not authenticated or request/cart is invalid
        CC-->>UI: Return structured 400 or 401 error
    else Checkout request is valid
        CC->>DB: Begin transaction
        loop Each product, sorted by ID
            CC->>DB: Load Produit with PESSIMISTIC_WRITE lock
            DB-->>CC: Return locked product and current stock
            CC->>CC: Compare requested quantity with locked stock
        end
        alt Product is missing or stock is insufficient
            CC->>DB: Roll back transaction
            CC-->>UI: Return 409 error with product and available stock
            Note over CC,Session: Cart is retained; no order or stock is changed
        else All requested quantities are available
            CC->>CC: Create Commande and CommandeProduit lines
            CC->>CC: Decrease locked product stock
            CC->>DB: Flush order, lines, purchase notices, and stock changes
            CC->>NL: Doctrine onFlush processes entity changes
            NL->>DB: Persist actor CRUD notices
            opt Product stock reaches zero
                NL->>DB: Persist critical notice for seller
            end
            opt Stock reaches a cart holder's quantity
                NL->>DB: Persist medium cart threshold notice
            end
            alt Persistence fails
                CC->>DB: Roll back transaction
                CC-->>UI: Return structured 500 error
            else Persistence succeeds
                CC->>DB: Commit transaction
                opt Product stock reaches zero
                    CC->>NS: Send seller stock-alert email
                    NS-->>CC: Confirm alert or report notification warning
                end
                CC->>Session: Clear cart
                CC-->>UI: Return order success and any notification warnings
            end
        end
    end
```

## Notification events and lazy UI data

The notification lifecycle listener runs during Doctrine `onFlush` and creates
low-severity notices for authenticated actors' entity create, update, and
delete operations. Reservation CRUD notices are limited to actors who are a
reservation requester or equipment owner. Separate business workflows create
reservation, purchase, equipment-unavailable, and stock notices for the
affected users.

```mermaid
sequenceDiagram
    autonumber
    actor User
    participant Controller as Controller or workflow
    participant ORM as Doctrine UnitOfWork
    participant Listener as Notification lifecycle listener
    participant DB as Database
    participant Layout as Twig base layout
    participant Extension as Lazy Twig function
    participant Repository as Notification repository
    User->>Controller: Perform operation
    Controller->>ORM: Schedule entity changes
    ORM->>Listener: Dispatch onFlush
    Listener->>DB: Persist applicable notices with business changes
    User->>Layout: Request a server-rendered page
    Layout->>Extension: Call notification_data once
    Extension->>Repository: Fetch latest five and unread count
    Repository->>DB: Run bounded notification queries
    DB-->>Layout: Return data for the shared notification rows
    Note over Layout,Repository: No layout render means no provider query
```

Each base layout calls the Twig function when rendered; the returned recent
items are displayed by a shared notification partial. The notifications index
passes its already-loaded list so the header does not issue duplicate queries.

### Entities without a standalone add endpoint

- `CommandeProduit` is created as part of **Place an order** above.
- `Notification` is created by the Doctrine lifecycle listener and by
  reservation, purchase, equipment, and stock workflows; it has no standalone
  add form.
- `CartItem` mirrors authenticated session cart entries and is removed when
  cart lines are removed or checkout completes.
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

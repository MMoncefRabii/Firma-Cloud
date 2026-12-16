# User Roles and Access (V2)

This document describes the role and route policy currently implemented in
[`security.yaml`](../config/packages/security.yaml), along with object-level
ownership checks in [`OwnerVoter.php`](../src/Security/Voter/OwnerVoter.php).
Route access is not a guarantee that every record or action on that route is
available: controller checks and ownership rules still apply.

## Role summary

| User role | Effective roles | Access currently granted |
|---|---|---|
| `ROLE_AGRICULTEUR` | `ROLE_AGRICULTEUR`, `ROLE_USER` | The ordinary authenticated-user route groups below. No separate farmer-only route permissions were found. |
| `ROLE_FOURNISSEUR` | `ROLE_FOURNISSEUR`, `ROLE_USER` | The same ordinary authenticated-user route groups. No separate supplier-only route permissions were found. |
| `ROLE_CLIENT` | `ROLE_CLIENT`, `ROLE_USER` | The same ordinary authenticated-user route groups. No separate client-only route permissions were found. |
| `ROLE_ADMIN` | `ROLE_ADMIN`, `ROLE_USER` | Admin-only route groups and ordinary authenticated-user route groups. The ownership voter grants administrators access to supported owned entities across users. |

[`User::getRoles()`](../src/Entity/User.php) adds `ROLE_USER` to every
authenticated account's stored roles. Registration accepts only the three
non-admin roles above; administrators are created through the trusted
`app:create-admin` command in [`CreateAdminCommand.php`](../src/Command/CreateAdminCommand.php).

## Ordinary authenticated-user routes

The `ROLE_USER` access-control rule grants these route groups to all four roles
above:

| Route group / path pattern | Typical area |
|---|---|
| `/`, `/dashboard` | Main and user dashboards |
| `/activity` | Projects and tasks activity |
| `/collaborateur` | Collaborator pages |
| `/commander`, `/check-auth` | Checkout and authentication status |
| `/equipements` | Equipment |
| `/infrastructures`, `/maintenances` | Infrastructure and maintenance |
| `/homepage` | User homepage and profile actions |
| `/notifications` | Notifications |
| `/operation` | Operations |
| `/plant` | Plants |
| `/productions` | Production |
| `/app_produits`, `/produits` | Products |
| `/ajouter-au-panier`, `/mettre-a-jour-panier`, `/supprimer-du-panier`, `/verifier-quantite` | Cart and product quantity |
| `/project` | Projects |
| `/reservations` | Equipment reservations |
| `/ressources` | Resources |
| `/security`, `/task`, `/weather` | Security, tasks, and weather |
| `/user` | User routes |
| `/test-email` | Test email endpoint |

These are the configured path prefixes and patterns, not a statement that
every URL beneath a prefix has the same behavior. Some routes also use
controller-level checks; for example, the homepage voter rejects banned users.

## Administrator-only routes

The `ROLE_ADMIN` access-control rule grants the following route groups only
to administrators:

| Route group / path pattern | Typical area |
|---|---|
| `/user/admin` | User administration |
| `/dashboardAdmin`, `/dashboard/users`, `/dashboard/stat` | Admin dashboard and user statistics |
| `/employee/efficiency` | Employee efficiency data |
| `/investisseurs`, `/agents` | Investor and agent pages |
| `/ressources/humaines` | Human resources |
| `/api/rentabilite` | Profitability API |
| `/finance`, `/depenses`, `/revenu`, `/revenus` | Finance, expenses, and revenue |
| `/commandes` | Order administration |
| `/dashboards` | Dashboards |

Administrators can also access the ordinary `ROLE_USER` routes. In addition,
the owner voter accepts `ROLE_ADMIN` for the entity types it supports, so
ownership restrictions on those objects do not limit an administrator. This
does not override unrelated route rules or other controller-specific
validation.

## Object-level access for ordinary users

Where the owner voter is applied, non-admin users are limited to records they
own or records under an entity they own. This includes projects and their
tasks; resources, productions and associated expenses, revenues and
operations; employees; equipment and infrastructure and their maintenance;
products; orders; notifications; and password-reset requests.

Reservations distinguish their participants: the renter may use the renter
actions, the equipment owner may manage incoming reservations, and either
participant may view a reservation where the participant check is used.
Marketplace reads and actions such as purchasing or requesting a reservation
can involve another user's listing; they do not grant permission to edit or
delete that user's listing.

## Public routes and unmatched paths

Login, registration, password reset, OAuth connection/check endpoints, and
the configured banned, archived, error, and access-denied pages are public.
The final access-control rule denies paths that do not match an earlier
public, admin, or authenticated-user rule.

## Policy note

`ROLE_AGRICULTEUR`, `ROLE_FOURNISSEUR`, and `ROLE_CLIENT` currently identify
account types but do not grant different route permissions from one another.
If those roles should have distinct capabilities, define explicit
role-specific access rules and controller checks, and cover them with tests.

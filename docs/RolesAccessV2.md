# User Roles and Access (V2)

Protected routes declare authorization with Symfony `#[IsGranted]` attributes
on their controller or action in `src/Controller/`. Public endpoint exceptions
are listed in [`security.yaml`](../config/packages/security.yaml); it does not
grant application access by path prefix or deny otherwise unmatched paths.
Unknown paths are handled by routing as 404s.

## Role summary

| User role | Effective roles | Access |
|---|---|---|
| `ROLE_AGRICULTEUR` | `ROLE_AGRICULTEUR`, `ROLE_USER` | Authenticated-user controller/actions and applicable ownership checks. |
| `ROLE_FOURNISSEUR` | `ROLE_FOURNISSEUR`, `ROLE_USER` | Same ordinary-user access as `ROLE_AGRICULTEUR`. |
| `ROLE_CLIENT` | `ROLE_CLIENT`, `ROLE_USER` | Same ordinary-user access as `ROLE_AGRICULTEUR`. |
| `ROLE_ADMIN` | `ROLE_ADMIN`, `ROLE_USER` | Admin-only and ordinary-user controller/actions; the ownership voter grants administrators access to supported owned entities. |

[`User::getRoles()`](../src/Entity/User.php) adds `ROLE_USER` to authenticated
accounts. Registration accepts only the three non-admin roles; administrators
are created through the trusted
[`app:create-admin`](../src/Command/CreateAdminCommand.php) command.

## Ordinary authenticated-user routes

`ROLE_USER` is required for the activity, collaborator, checkout status,
dashboard, equipment, infrastructure, homepage/profile, login home/logout,
notifications, operation, plant, production, products/cart, projects,
reservations, resources, security, tasks, weather, and user routes. Most of
these controllers apply the role at class scope; mixed controllers declare
requirements on each protected action.

## Administrator routes

`ROLE_ADMIN` is required for user administration, admin dashboards and
statistics, employee/human-resources pages, profitability APIs, finance,
expenses, revenues, order administration, sales dashboards, and investments.
Some controllers contain both user and admin endpoints; their actions carry
separate requirements so a similarly named route cannot inherit the wrong
role.

## Object-level access

[`OwnerVoter`](../src/Security/Voter/OwnerVoter.php) enforces ownership for
users, projects and tasks, resources and production-related records,
employees, equipment, infrastructure, products, orders, notifications, and
password-reset requests. Existing controller checks apply the voter to
operations where a record is read or changed. Reservations additionally
distinguish the renter (`OWNER`), equipment owner (`EQUIPMENT_OWNER`), and
either participant (`RESERVATION_PARTICIPANT`). Administrators are allowed by
the voter for supported subjects.

Marketplace reads, purchasing, and reservation requests can involve another
user's listing; those actions do not grant permission to edit or delete the
listing itself.

## Public endpoints

Login and registration, password reset and account restoration, OAuth
connection/check endpoints, account status/error pages, product images, and
the checkout submission endpoint remain public. Checkout itself returns an
unauthorized response to anonymous callers. The homepage, profile archive
action, and logout require `ROLE_USER`.

The three registration roles remain equivalent for authorization purposes.
If they need distinct capabilities, define separate action requirements and
cover them with tests.

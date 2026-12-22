# Registration Roles and Access

## Registration role validation

The registration endpoint in [`UserController.php`](../src/Controller/UserController.php)
accepts only these submitted values and assigns the mapped role:

| Submitted value | Stored role |
|---|---|
| `agriculteur` | `ROLE_AGRICULTEUR` |
| `fournisseur` | `ROLE_FOURNISSEUR` |
| `client` | `ROLE_CLIENT` |

`ROLE_ADMIN` is not accepted during public registration. It should only be
assigned through a trusted administrative process.

## Authorization

Protected routes declare `ROLE_USER` or `ROLE_ADMIN` requirements on controller
classes or individual actions. Public endpoint exceptions remain in
[`security.yaml`](../config/packages/security.yaml). Object ownership and
reservation-participant checks are enforced by
[`OwnerVoter.php`](../src/Security/Voter/OwnerVoter.php).

All three registration roles inherit `ROLE_USER` through
[`User::getRoles()`](../src/Entity/User.php), so they currently have the same
ordinary-user permissions. See
[`RolesAccessV2.md`](./RolesAccessV2.md) for the route groups and object-level
policy.

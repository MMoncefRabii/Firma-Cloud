# Registration Roles and Access

## Registration role validation

The registration endpoint performs server-side validation in
[`UserController.php`](../src/Controller/UserController.php). It accepts only
these submitted form values and maps them to the corresponding Symfony roles:

| Submitted value | Stored role |
|---|---|
| `agriculteur` | `ROLE_AGRICULTEUR` |
| `fournisseur` | `ROLE_FOURNISSEUR` |
| `client` | `ROLE_CLIENT` |

The role is read from the POST data, checked against this allowlist, and a
validation error is added if the value is missing, is not a string, or is not
one of the listed values. User creation proceeds only when there are no
validation errors, and it assigns the mapped role rather than the submitted
value. These are the appropriate roles to allow through public registration:
`ROLE_ADMIN` is not in the allowlist and should only be assigned through a
trusted administrative process.

## What each role can access

The current access rules are path-based in
[`security.yaml`](../config/packages/security.yaml). All three registration
roles have the same access: the configuration grants the shared `ROLE_USER`
permission to the ordinary application route groups, not different
permissions to each named role. [`User.php`](../src/Entity/User.php) adds
`ROLE_USER` to every user's roles. The homepage also uses
[`UserVoter.php`](../src/Security/UserVoter.php), which permits a signed-in,
non-banned user with `ROLE_USER`.

| Role | Actions and route groups currently allowed | Role-specific difference |
|---|---|---|
| `ROLE_AGRICULTEUR` | Shared `ROLE_USER` routes: activity, collaborator, dashboard, equipment, infrastructure, homepage, maintenance, notifications, operations, plants, production, products, cart operations, projects, reservations, resources, security, tasks, weather, user routes, and test-email. | None found in access-control rules. |
| `ROLE_FOURNISSEUR` | Same shared `ROLE_USER` route groups listed above. | None found in access-control rules. |
| `ROLE_CLIENT` | Same shared `ROLE_USER` route groups listed above. | None found in access-control rules. |

The route names above summarize the `ROLE_USER` path patterns; access to an
individual route still depends on that route existing and its own controller
behavior. Routes not matched by a public or authenticated rule are denied by
the final catch-all rule.

## Privileged and public routes

The following route groups require `ROLE_ADMIN` and are not granted to the
three registration roles: user administration, the admin dashboard and user
statistics, employee efficiency, investors, agents, human resources,
profitability API, finance, expenses, revenue, orders, and dashboards.

Login, registration, password reset, OAuth connection/check endpoints, and
the listed account status/error pages are configured as public. These are
available regardless of the user's role.

## Access-control observation

The named roles currently identify account types but do not enforce different
permissions from one another. The inspected references to these roles outside
registration primarily provide registration choices and filter users in the
admin user list. If the intended product policy is for farmers, suppliers, and
clients to have different capabilities, add explicit role-specific
authorization rules (and tests); hiding or showing UI controls alone would not
secure those actions.

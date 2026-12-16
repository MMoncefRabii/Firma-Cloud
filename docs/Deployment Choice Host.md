# Deployment Host Choice

**Decision date:** 2026-12-14  
**Status:** Provisional; reassess during deployment

## Requirements

- Host the lab application on a free tier.
- Do not require a credit card.
- Prefer an environment that helps the project practice a production-style deployment.

## Options considered

| Option | Notes |
| --- | --- |
| Google Cloud | Not selected because its free-tier signup requires a credit card. |
| Render + Neon | Selected provisionally: Render for the application and Neon for PostgreSQL. |
| Free PHP shared hosting | Considered as a possible no-card alternative, but it is less representative of a container-based production deployment. |

## Decision and rationale

We could not establish sufficiently reliable, current information to compare all candidate providers against the no-credit-card requirement and the application's practical needs with confidence. We therefore chose **Render + Neon** as the next option to try, rather than treating it as a proven or permanent choice.

We will validate account signup, free-tier limits, deployment behavior, and application compatibility as we proceed. If the providers require a payment card, exceed the free-tier constraints, or prove unsuitable for the application, we will revisit the decision and choose another approach.

This choice has known compatibility work: the application currently uses MariaDB-specific configuration and SQL, while Neon provides PostgreSQL. The application also writes uploads and sessions to local files, which may not persist reliably on a hosted service. These concerns will be assessed during implementation; this record does not imply they have been resolved.

## Deployment preparation plan

**Priority** is urgency (0 = lowest, 100 = highest). **Severity** is the likely impact if a step is left unresolved.

### At a glance

| # | Focus | Priority | Severity |
| :-: | --- | :-: | :-: |
| 1 | Check provider eligibility and limits | **100/100** | **High** |
| 2 | Check PostgreSQL compatibility | **100/100** | **High** |
| 3 | Define the app runtime and build | **85/100** | **High** |
| 4 | Plan persistent uploads and sessions | **80/100** | **High** |
| 5 | Configure production secrets and integrations | **75/100** | **High** |
| 6 | Plan background message processing | **65/100** | **Medium** |
| 7 | Rehearse and verify deployment | **60/100** | **High** |

### Step-by-step details

#### 1. Check provider eligibility and limits

**Priority:** 100/100 · **Severity:** High

- Confirm Render and Neon signup meets the no-payment-card requirement.
- Check current free-tier limits, including availability or sleep behavior, storage, database connections, and usage caps.
- Reconsider the hosting choice before starting provider-specific implementation if a requirement is not met.

#### 2. Check PostgreSQL compatibility

**Priority:** 100/100 · **Severity:** High

- Find MariaDB/MySQL-specific migration SQL, Doctrine settings and functions, entity mappings, and repository queries.
- Decide how to create a PostgreSQL schema, adapt queries, and migrate any data that must be retained.
- Validate the result against a clean PostgreSQL database before relying on Neon.

#### 3. Define the app runtime and build

**Priority:** 85/100 · **Severity:** High

- Choose how Render will run Symfony (for example, in a container).
- Specify the PHP version and extensions, web server and start command, port handling, and production environment.
- Make sure dependencies install and frontend assets build reliably from the repository.

#### 4. Plan persistent uploads and sessions

**Priority:** 80/100 · **Severity:** High

- Decide how uploaded images currently written under `public/uploads` will persist across deploys and restarts.
- Choose persistent or external object storage and how the app will access it.
- Replace or otherwise address file-based sessions currently stored under `var/sessions`.

#### 5. Configure production secrets and integrations

**Priority:** 75/100 · **Severity:** High

- Set production environment variables securely, including `APP_SECRET`, Neon `DATABASE_URL`, mail, Google OAuth, Stripe, and required weather or plant API keys.
- Update OAuth callback and Stripe webhook URLs for the deployed domain.
- Verify mail delivery and select the intended Stripe mode. Never commit credentials.

#### 6. Plan background message processing

**Priority:** 65/100 · **Severity:** Medium

- Identify which messages are queued and decide whether to run a separate Messenger worker or change their transport.
- Confirm required database tables, retry behavior, and failed-message handling.
- Decide how the worker will start and how its health will be monitored.

#### 7. Rehearse and verify deployment

**Priority:** 60/100 · **Severity:** High

- Deploy first against a clean or test PostgreSQL database and apply migrations deliberately.
- Verify login, core create/read/update flows, uploads, mail and queue processing, logs, and restart/recovery behavior.
- Record remaining limitations before treating the service as production-ready.

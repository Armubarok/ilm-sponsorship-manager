# ILM Sponsorship Manager

An idempotency-first WordPress plugin for managing ILM Tours' sponsorship workflow integrated with WooCommerce products—covering sponsor contribution intake, recipient requests, atomic unit allocation, and fulfillment to external providers (such as Tutor LMS and FooEvents).

## Key Features

- **Contributions** — Safely records sponsorship funds and units arriving through WooCommerce.
- **Requests** — Accepts sponsorship requests from users with eligibility checks to prevent duplicate claims.
- **Allocations** — Atomic, transaction-safe allocation engine that distributes available units to approved requests.
- **Entitlements & Fulfillment** — Execution layer that interacts with external providers, calling `check_existing()` before making state changes to prevent duplicates.
- **Manual Fulfillment Workflow** — Admin workflow for resolving `failed_permanent` entitlements with audit logging and a required `external_reference`.
- **Notifications** — Event-driven HTML email notifications for sponsors, recipients, and administrators.
- **Refund Reconciliation** — Idempotent WooCommerce refund handling. Flags contributions as `refunded_review` if a refund cuts into allocated units, without automatically revoking user access.
- **REST API & Webhooks** — Headless endpoints under `/wp-json/ilm-sponsorship/v1` with HMAC SHA256 signature verification for incoming webhooks.
- **WP-CLI** — Built-in CLI commands for status checks and internal testing.

## Architecture

Data flows unidirectionally through four core domains:

```text
Contribution
      ↓
Allocation  ←  Request
      ↓
Entitlement
      ↓
External Fulfillment
```

See [ARCHITECTURE.md](ARCHITECTURE.md) for full domain and reconciliation details, and [CHANGELOG.md](CHANGELOG.md) for version history.

## Directory Structure

```text
ilm-sponsorship-manager/
├── ilm-sponsorship-manager.php   # Plugin entry point & activation hooks
├── ARCHITECTURE.md               # Domain architecture & refund reconciliation docs
├── CHANGELOG.md                  # Version changelog
├── admin/                        # Admin pages & list tables (Dashboard, Allocations, Quota, Refund Reviews, etc.)
├── includes/                     # Core engine (Activator, Allocation, Approval, REST API, Webhooks, CLI, Logger)
│   └── integrations/             # WooCommerce & My Account integrations
├── public/                       # Frontend shortcodes
└── templates/                    # WooCommerce product templates (single & variable)
```

## Requirements & Installation

- WordPress with PHP 8.0+
- WooCommerce active (initialized on `plugins_loaded`)

Installation steps:
1. Upload the `ilm-sponsorship-manager` folder to `/wp-content/plugins/`.
2. Activate the plugin from the **Plugins** screen in WordPress Admin.
3. Database tables and migrations run automatically on activation.

## Usage

### Shortcode

- `[ilm_sponsorship_request_form]` — Renders the frontend sponsorship request form.

### REST API (`/wp-json/ilm-sponsorship/v1`)

| Endpoint | Method | Description |
| --- | --- | --- |
| `/contributions`, `/contributions/{id}` | `GET` | List or retrieve contribution details |
| `/requests`, `/requests/{id}` | `GET` | List or retrieve request details |
| `/allocations`, `/allocations/{id}` | `GET` | List or retrieve allocation details |
| `/allocations/{id}/cancel` | `POST` | Cancel an allocation |
| `/entitlements`, `/entitlements/{id}` | `GET` | List or retrieve entitlement details |
| `/entitlements/{id}/retry` | `POST` | Retry entitlement fulfillment |
| `/entitlements/{id}/resolve` | `POST` | Manually resolve a failed entitlement |
| `/refund-reviews` | `GET` | List refund review items |
| `/refund-reviews/{id}/dismiss` | `POST` | Dismiss a refund review warning |
| `/refund-reviews/{id}/revocation` | `POST` | Handle revocation follow-up for a refund |
| `/webhooks/receive` | `POST` | Incoming webhook receiver validating `X-ILM-Signature`, `X-ILM-Timestamp`, and `X-ILM-Idempotency-Key` |

### WP-CLI

```bash
wp ilm sponsorship status
wp ilm sponsorship create_test_contribution
```

## Security Notes

- **Webhook Secret:** `DEFAULT_SECRET` in `includes/class-webhooks.php` is strictly a local development placeholder. In production, **always** override it via the `ilm_sponsorship_webhook_secret` filter using a strong secret stored in `wp-config.php` or an environment variable:

```php
add_filter( 'ilm_sponsorship_webhook_secret', function () {
    return defined( 'ILM_WEBHOOK_SECRET' ) ? ILM_WEBHOOK_SECRET : '';
} );
```

- Never commit API credentials, tokens, database dumps, or production logs to this repository.
- All state-changing actions are protected with nonces, capability checks, input sanitization, and audit logging (passwords and API keys are never logged).

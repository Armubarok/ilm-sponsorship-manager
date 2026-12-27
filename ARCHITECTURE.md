# Architecture

The system operates on a linear, unidirectional data model consisting of four primary domains:

1. **Contribution**: Sponsorship resources supplied by a sponsor.
2. **Request**: A recipient asking for sponsorship.
3. **Allocation**: An administrator mathematically assigning units from a Contribution to a Request.
4. **Entitlement**: The actual attempt to fulfill the allocated unit and grant access.

```text
Contribution
      ↓
Allocation  ←  Request
      ↓
Entitlement
      ↓
External Fulfillment
```

## Entitlements & Fulfillment

An Allocation does NOT guarantee access. An Allocation spawns one or more Entitlements based on the provider's *cardinality* (`single` or `per_unit`).

The Fulfillment layer uses an Idempotency-first Provider interface. It relies on `check_existing()` before making state changes to ensure users who already have access do not receive a duplicate allocation.

If an external API is unavailable or unverified (e.g., Umrah Books without real products on the server), the Entitlement fails securely into a `failed_permanent` state, prompting the Manual Fulfillment Workflow.

## Notifications

The Notification System is event-driven. It listens to core domain hooks (e.g., `ilm_sponsorship_request_created`) and sends HTML-templated emails. Technical failure details are strictly hidden from users and logged internally for admins.

## Manual Fulfillment Workflow

Administrators can manually resolve stuck or `failed_permanent` Entitlements.
The system enforces strict concurrency-safe `UPDATE` statements to prevent double-fulfillment. The admin must explicitly supply an `external_reference` and `fulfillment_notes`. These actions are heavily logged in the Audit Trail.

## Security

- All state transitions use nonces and capability checks.
- Form data is sanitized strictly using `absint()`, `sanitize_text_field()`, etc.
- System operates securely in UTC via standard WordPress PHP APIs.

## Refund Reconciliation

Financial reversal and access revocation are separated explicitly. When a WooCommerce refund occurs, the system utilizes transaction-based locking to recalculate `refunded_quantity` and `available_quantity`.

- **Idempotency**: Processed refunds are tracked in the audit log via `sponsorship_refund_processed` mapping to the WooCommerce refund ID. Duplicate refund webhooks are ignored safely.
- **Review System**: If a refund cuts into already-allocated sponsorship units, the system flags the Contribution as `refunded_review`. Administrators can inspect the affected Entitlements in the **Refund Reviews** UI.
- **Revocation Safety**: Access is never automatically revoked upon a refund. The provider interface declares `revoke()`, but all current implementations return `not_supported` to guarantee data safety until explicitly authorized automated revocation routes are built and verified.

## REST API & Webhooks

The system exposes a headless interface under the `/wp-json/ilm-sponsorship/v1` namespace.
- **REST Endpoints**: Map directly to domain service mutations (e.g., `ILM_Sponsorship_Manager_Request::create`), ensuring that external applications cannot bypass the eligibility, idempotency, or audit mechanisms.
- **Webhooks**: An incoming webhook router (`/webhooks/receive`) validates payloads using HMAC SHA256 (`X-ILM-Signature`), restricts replay attacks via `X-ILM-Timestamp`, and enforces strict idempotency using `X-ILM-Idempotency-Key` validated against the core audit log (`wp_ilm_sponsorship_logs`).

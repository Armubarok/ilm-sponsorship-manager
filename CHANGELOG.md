# Changelog

## Phase 9B: Headless REST API & Webhooks
- **Added**: REST API namespace `/wp-json/ilm-sponsorship/v1` for authenticated external Read/Write operations.
- **Added**: Webhooks receiver at `/wp-json/ilm-sponsorship/v1/webhooks/receive` supporting HMAC verification, replay protection, and idempotency.

## Phase 9A: Tutor LMS Revocation
- **Added**: Native `cancel_course_enrol` integration for Tutor LMS via the Provider interface with robust fail-safes and idempotency.

## Phase 8: Refund Reconciliation & Safe Revocation
- **Added**: `ILM_Sponsorship_Manager_Refund_Reconciliation` service.
- **Added**: **Refund Reviews** Admin UI (`WP_List_Table`) for contributions stuck in `refunded_review`.
- **Added**: Explicit Revocation framework attached to the Provider Interface.
- **Added**: Safe idempotency for WooCommerce refunds via Audit Log tracking to prevent double deductions.
- **Improved**: WooCommerce integration delegates all refund math to the Reconciliation service.

## Phase 7: Notifications & Manual Workflow
- **Added**: HTML Email Notification system for 10 distinct state transition events.
- **Added**: Manual Fulfillment administrative workflow for `failed_permanent` entitlements.
- **Added**: External Reference correction workflow.
- **Added**: Dashboard metrics service class.
- **Improved**: Entitlement `WP_List_Table` UI with advanced filters and search functionality.
- **Improved**: Retry fulfillment warns administrators if attempting to retry a `failed_permanent` status.
- **Security**: Introduced pessimistic atomic state transitions for manual fulfillment to prevent race conditions.

## Phase 6: Content Fulfillment & Provider Discovery
- **Added**: Recorded Content provider stub.
- **Added**: Umrah Books provider stub.
- **Improved**: Provider routing protects generic WooCommerce products (`target_type="product"`) using metadata mapping.

## Phase 5: Entitlements
- **Added**: Central Fulfillment resolver and Provider interfaces.
- **Added**: Tutor LMS adapter.
- **Added**: FooEvents adapter stub.
- **Refactored**: Dynamic cardinality logic (`single` vs `per_unit`) during entitlement generation.

## Phase 4: Allocation
- **Added**: Allocation Engine.
- **Security**: Idempotency Key matching hardened to require identical operation parameters.

## Phase 1-3
- Core Foundation, Contribution & WooCommerce Integration, and Sponsorship Request systems.

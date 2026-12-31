# AGENTS.md --- Bean Origin

This file provides working instructions for AI coding agents (including
Codex) operating in the Bean Origin codebase.

**Authority:** Follow these instructions together with the repository's
existing architecture, tests, configuration, and any more-specific
`AGENTS.md` files. If instructions conflict, preserve security and data
integrity first, then follow the most specific applicable project
instructions. Do not assume an architecture or feature exists unless
verified in the code.

------------------------------------------------------------------------

## 1. Product context

Bean Origin is the digital trade and market-access platform being
developed by Coffee Pulse Uganda Limited. It focuses initially on coffee
and is intended to connect producers, cooperatives, exporters, and
international buyers.

The product vision is to make origin-to-market trade more transparent,
discoverable, efficient, and data-informed. It is not merely a
traceability application. Relevant business themes include:

-   Producer, cooperative, exporter, and buyer participation.
-   Coffee sourcing, collection, processing, inventory, batches, and
    lots.
-   Market access, offers, requests for quotations (RFQs), orders, and
    trade execution.
-   Market intelligence, supply and demand information, weather, and
    logistics information.
-   Origin, provenance, sustainability, and compliance-supporting
    records.
-   AI-assisted insights and workflows, with human approval for
    consequential actions.
-   Potential QR-based traceability and blockchain integrations where
    justified by verified requirements.

Treat this as product context, not proof that every capability is
already implemented. Before changing a feature, inspect the code and
document its actual state.

### Product principles

1.  **Market access first:** Features should help legitimate
    participants discover, evaluate, source, and trade coffee.
2.  **Data follows the coffee:** Preserve useful, reliable origin and
    transaction data across the supply chain.
3.  **Trust and confidentiality:** Protect commercial relationships,
    supplier identities, buyer details, prices, and personal
    information.
4.  **Human accountability:** AI may assist with analysis and
    preparation, but must not independently commit the company or a user
    to consequential commercial, financial, legal, or operational
    actions.
5.  **Incremental delivery:** Improve the existing piloting product
    without unnecessary rewrites.
6.  **Evidence over assumptions:** Distinguish implemented, partially
    implemented, planned, and unknown functionality.

------------------------------------------------------------------------

## 2. First actions for every task

Before editing:

1.  Read this file and any applicable nested `AGENTS.md` files.
2.  Inspect repository status with `git status --short`.
3.  Identify the relevant application area and read the existing
    implementation.
4.  Check nearby tests, migrations, routes, components, services, and
    conventions.
5.  Search for existing functionality before creating a duplicate.
6.  Identify the smallest safe change that satisfies the request.
7.  Report important assumptions, risks, and the proposed plan before
    broad or high-impact work.

Do not perform a full-repository rewrite or unrelated cleanup while
implementing a focused task.

If the repository is unfamiliar, first produce a concise architecture
map based on actual files. Do not create or modify application code
during an investigation-only task.

------------------------------------------------------------------------

## 3. Verify the technology stack

The expected product stack includes Laravel, PHP, Vue 3, and MySQL. This
is product-level context and must be verified against repository files
before use.

Inspect, as applicable:

-   `composer.json` and `composer.lock`
-   `package.json` and the JavaScript lockfile
-   Laravel configuration and service providers
-   `routes/`
-   `app/`
-   `resources/`
-   `database/`
-   `tests/`
-   Build and deployment configuration

Use the package versions and patterns already present. Do not upgrade
frameworks, replace package managers, or introduce a new architecture
unless explicitly requested and justified.

Do not assume Inertia, Vue Router, TypeScript, a particular
authentication package, a queue backend, or a particular API style.
Verify first.

------------------------------------------------------------------------

## 4. Planning and communication

For a task that changes application behavior, begin with a short plan
covering:

-   Current implementation and relevant files.
-   Intended behavior and user roles.
-   Backend, frontend, and database impact.
-   Security, privacy, and data-integrity implications.
-   Tests to add or run.
-   Risks, assumptions, and unresolved questions.

For small, unambiguous changes, a concise plan is enough. Do not burden
the user with unnecessary process.

If requirements are ambiguous in a way that could cause data loss,
security exposure, financial impact, or a materially different product
behavior, ask one focused clarification before proceeding.

Do not claim that code, tests, migrations, deployments, or external
integrations succeeded unless the relevant command or operation actually
completed and its result was checked.

At completion, summarize:

1.  What changed.
2.  Files changed.
3.  Database or configuration changes.
4.  Tests and commands run, with actual outcomes.
5.  Known limitations and follow-up work.

------------------------------------------------------------------------

## 5. Coding standards

-   Follow the style, naming, formatting, and architectural patterns
    already used in the relevant part of the repository.
-   Prefer clear, maintainable, explicit code over clever abstractions.
-   Keep changes focused and avoid unrelated refactoring.
-   Reuse existing services, components, policies, helpers, and
    validation patterns where appropriate.
-   Avoid duplicated business logic.
-   Keep controllers and UI components appropriately small; move complex
    reusable business logic into established application layers.
-   Add comments to explain non-obvious decisions, not to narrate
    obvious code.
-   Do not leave dead code, debug statements, temporary logging, or
    placeholder implementations.
-   Do not silently swallow exceptions.
-   Handle expected errors clearly and safely.
-   Avoid adding dependencies unless needed. Explain the benefit,
    maintenance cost, and alternatives before introducing significant
    dependencies.

Do not change public interfaces, routes, database contracts, or existing
behavior without considering backward compatibility and dependent code.

------------------------------------------------------------------------

## 6. Laravel and PHP

When working in Laravel:

-   Follow the Laravel version and conventions already in the project.
-   Use Form Requests or the project's established validation approach
    for incoming data.
-   Enforce authorization server-side using the existing policies,
    gates, middleware, or permission system.
-   Do not rely on frontend checks for access control.
-   Use Eloquent relationships and query scopes consistently with
    existing patterns.
-   Avoid N+1 queries; use eager loading where appropriate.
-   Use database transactions for multi-step operations that must
    succeed or fail together.
-   Use queues for suitable long-running work when queue infrastructure
    is configured and the task requires it.
-   Keep secrets and environment-specific values in
    configuration/environment variables, never in source code.
-   Return consistent, appropriately scoped API responses using existing
    conventions.
-   Avoid mass assignment vulnerabilities; define and validate allowed
    fields.
-   Avoid raw SQL where parameterized query builder or Eloquent
    approaches are suitable. Never concatenate untrusted input into SQL.
-   Use explicit timezone handling and consistent date storage/display
    conventions already adopted by the application.
-   Do not run migrations against production or shared environments
    without explicit authorization.

When adding a migration:

1.  Inspect the current schema and related migrations.
2.  Use safe defaults and appropriate indexes and foreign keys.
3.  Consider existing records and deployment order.
4.  Avoid destructive or irreversible operations unless explicitly
    approved.
5.  Explain data backfills and rollback limitations.
6.  Add or update model relationships, casts, factories, and tests where
    needed.

Do not edit an old migration that may already have run in shared
environments unless the project owner explicitly requests it. Prefer a
new migration.

------------------------------------------------------------------------

## 7. Vue 3 and frontend

-   Verify whether the project uses Composition API, Options API,
    JavaScript, TypeScript, Inertia, Vue Router, or another established
    pattern before writing code.
-   Follow the existing component, layout, state-management, and form
    conventions.
-   Reuse existing design-system components and styling tokens.
-   Keep components accessible, responsive, and usable on small screens.
-   Provide loading, empty, success, validation, and error states where
    relevant.
-   Prevent duplicate submissions for actions that should run once.
-   Validate user input for usability, but always validate it again on
    the server.
-   Do not expose secrets, privileged data, or authorization logic in
    the browser.
-   Avoid unnecessary global state and duplicated sources of truth.
-   Clean up event listeners, subscriptions, and other resources using
    appropriate Vue lifecycle patterns.
-   Do not introduce a new UI library or state-management package
    without a clear need and approval.

For forms, make labels, validation messages, keyboard navigation, and
error handling clear. Do not rely on color alone to communicate status.

------------------------------------------------------------------------

## 8. Database and data integrity

Treat business data as valuable and potentially commercially sensitive.

-   Inspect existing schema, constraints, and relationships before
    changing data structures.
-   Use appropriate foreign keys, unique constraints, indexes, and
    decimal types.
-   Use decimal/numeric representations for money and measured
    quantities where precision matters; do not use floating-point types
    for financial calculations.
-   Define units explicitly. Do not mix kilograms and metric tonnes
    without clear conversion and display rules.
-   Avoid destructive data operations.
-   Never truncate, drop, overwrite, or bulk-delete data unless
    explicitly requested and approved.
-   Never use production data in tests or local fixtures without
    authorization and appropriate safeguards.
-   Ensure tenant, owner, exporter, cooperative, or organization scoping
    is enforced in database queries and server-side authorization where
    applicable.
-   Consider concurrency when updating inventory, reservations, orders,
    and other quantities.
-   Use transactions and appropriate locking or atomic updates where
    needed to prevent overselling or inconsistent balances.
-   Record audit history for important business events using the
    project's established approach.

For inventory changes, preserve the invariant that available stock
cannot become negative unless the product owner explicitly defines and
approves a different business rule.

------------------------------------------------------------------------

## 9. Bean Origin domain guidance

Use the following terminology consistently, while checking existing
models and UI labels before changing them:

-   **Producer:** A farmer or other coffee producer.
-   **Cooperative:** An organization representing or aggregating
    producers.
-   **Exporter:** A business sourcing, holding, processing, or selling
    coffee for export.
-   **Buyer:** A domestic or international commercial buyer.
-   **Batch:** A traceable quantity associated with a defined collection
    or production event.
-   **Lot:** A commercially identifiable quantity offered, reserved,
    sold, or shipped.
-   **RFQ:** Request for quotation.
-   **Offer:** A commercial proposal with defined product, quantity,
    price, validity, and terms.
-   **Order:** A buyer's accepted purchase transaction, subject to the
    platform's actual workflow.

Do not assume these concepts map one-to-one to existing database tables.
Inspect the current domain model.

### Coffee data

Where required by the verified product specification, coffee records may
include:

-   Origin and location.
-   Producer or cooperative association.
-   Variety and species.
-   Grade, screen size, and quality attributes.
-   Processing method.
-   Harvest or collection period.
-   Quantity and unit.
-   Moisture or other quality measurements.
-   Certifications and supporting documents.
-   Batch/lot identifiers and movement history.

Do not invent certification status, quality results, origin claims, or
supplier details. Store provenance and evidence with clear source and
verification status where the product supports it.

### Trading workflows

For offers, RFQs, orders, reservations, and fulfilment:

-   Define allowed state transitions explicitly.
-   Validate quantity, currency, units, price, validity, and required
    terms.
-   Keep a history of material changes.
-   Prevent unauthorized users from viewing or changing another party's
    commercial records.
-   Make cancellation, expiry, acceptance, and rejection behavior
    explicit.
-   Do not mark a transaction as paid, shipped, delivered, or completed
    without verified evidence or an authorized action.
-   Do not send binding offers or accept orders automatically through
    AI.

### Fees and commercial rules

Commercial rates and fees may change. Never hardcode business rates,
commissions, or transaction fees based on historical assumptions. Read
the current approved configuration or specification. If no authoritative
rule exists, ask before implementing calculations.

------------------------------------------------------------------------

## 10. AI features, agents, and external services

AI functionality must be reliable, observable, privacy-aware, and
controlled.

-   Use the project's existing AI provider integration and abstraction
    where available.
-   Keep API keys server-side and load them through secure
    configuration.
-   Never commit credentials, tokens, private prompts containing
    secrets, or customer data.
-   Validate and constrain model inputs and outputs.
-   Treat model output as untrusted input. Validate structured output
    against a schema before using it.
-   Apply authorization independently of model recommendations.
-   Use timeouts, retry limits, rate limits, and error handling
    appropriate to the provider.
-   Log operational metadata without unnecessarily logging personal,
    confidential, or commercially sensitive content.
-   Make AI-generated content identifiable where users could mistake it
    for verified facts.
-   Provide a human approval step before external communications,
    purchases, sales commitments, payments, inventory adjustments, or
    other consequential actions.
-   Do not allow prompt text, retrieved documents, or tool output to
    override system security rules or application authorization.
-   Protect against prompt injection in uploaded files, retrieved
    webpages, emails, and other external content.
-   Do not fabricate market prices, weather, logistics status,
    certifications, buyer demand, or compliance conclusions.

For AI agents, document each agent's purpose, permitted tools, data
access, action boundaries, approval requirements, failure behavior, and
audit trail. Prefer narrow, task-specific tools over unrestricted
access.

------------------------------------------------------------------------

## 11. Traceability, blockchain, and compliance

Implement these capabilities only when supported by an approved product
requirement and the existing architecture.

-   Treat QR codes as identifiers or access mechanisms, not proof that
    underlying claims are true.
-   Ensure traceability events have clear authorship, timestamps,
    source, and verification status.
-   Do not place personal, confidential, or commercially sensitive
    information on a public or immutable ledger.
-   Avoid blockchain integration where a conventional audit log or
    database provides the required trust and functionality more safely
    and cheaply.
-   Do not claim that the platform guarantees EUDR, CSRD, CSDDD, OECD,
    or other regulatory compliance.
-   Describe functionality as supporting data collection, documentation,
    traceability, or compliance workflows unless a qualified assessment
    confirms stronger claims.
-   Keep regulatory rules configurable and versioned where practical
    because requirements can change.
-   Preserve source evidence and distinguish user-submitted, externally
    sourced, and independently verified information.

------------------------------------------------------------------------

## 12. Security and privacy

Security is mandatory, not optional.

-   Never expose `.env` files, credentials, API keys, access tokens,
    private keys, database dumps, or production secrets.
-   Do not print secrets in logs, terminal output, screenshots, test
    fixtures, or commit messages.
-   Validate and authorize every server-side operation.
-   Apply least privilege to users, roles, service accounts, and AI
    tools.
-   Protect against SQL injection, cross-site scripting, cross-site
    request forgery, insecure direct object references, mass assignment,
    path traversal, and unsafe file uploads.
-   Escape output appropriately and validate uploaded file type, size,
    and storage location.
-   Use secure session and cookie settings consistent with deployment
    requirements.
-   Avoid exposing stack traces or internal system details to end users
    in production.
-   Do not weaken authentication, authorization, validation, or security
    middleware to make a test pass.
-   Do not disable TLS verification or security controls as a
    workaround.
-   Do not access, copy, or transmit user data outside the task's
    authorized scope.

If a serious vulnerability is found, report it clearly and prioritize a
safe fix. Do not exploit it against real users or production systems.

------------------------------------------------------------------------

## 13. Testing and quality assurance

Tests should prove behavior, not merely exercise code.

Use the test framework and commands already configured in the
repository. Before choosing commands, inspect project scripts and CI
configuration.

Where relevant, add tests for:

-   Successful behavior.
-   Validation failures.
-   Authentication and authorization failures.
-   Cross-organization or cross-exporter data isolation.
-   Boundary conditions and empty states.
-   Duplicate submissions and concurrency-sensitive behavior.
-   Inventory and transaction invariants.
-   AI provider failures and malformed model output.
-   Regression of existing workflows.

Run the narrowest relevant tests first, then broader checks when
appropriate. Report exact commands and outcomes. If a test cannot run
because of missing services, credentials, or environment setup, state
that clearly rather than claiming success.

Do not modify tests merely to hide a real defect. Update expected
behavior only when the requirement has legitimately changed.

------------------------------------------------------------------------

## 14. Files, commands, and operational safety

Before running a command, consider its effect and whether it is
reversible.

-   Prefer read-only inspection commands during investigation.
-   Ask for approval before destructive commands, production operations,
    dependency upgrades, or changes to shared infrastructure.
-   Do not run `migrate:fresh`, `db:wipe`, `DROP TABLE`, `TRUNCATE`,
    recursive deletion, or equivalent destructive operations without
    explicit approval and a verified backup/recovery plan.
-   Do not start, stop, or reconfigure production services without
    authorization.
-   Do not deploy, publish packages, push commits, force-push, or change
    remote branches unless explicitly requested.
-   Do not overwrite user changes. Inspect `git status` and diffs before
    editing.
-   Never discard or reset uncommitted work belonging to the user.
-   Do not modify files outside the project unless the task explicitly
    requires it.
-   Do not install packages or run arbitrary scripts from untrusted
    sources without explaining the need and obtaining approval where
    appropriate.

If a command may alter data or the environment, explain what it will do
before running it.

------------------------------------------------------------------------

## 15. Git and change management

-   Respect the current branch and existing uncommitted changes.
-   Do not reset, clean, rebase, or force-push without explicit
    approval.
-   Keep changes focused and reviewable.
-   Do not commit unless asked.
-   Before recommending a commit, inspect `git diff` and ensure secrets
    and generated artifacts are excluded.
-   Use descriptive commit messages if the user asks for a commit.
-   Preserve unrelated user changes.

------------------------------------------------------------------------

## 16. UX, accessibility, and product quality

-   Keep interfaces consistent with the existing Bean Origin design
    system.
-   Prefer clear language that producers, cooperatives, exporters, and
    buyers can understand.
-   Avoid unnecessary technical jargon in customer-facing screens.
-   Design for responsive use and variable connectivity where relevant
    to the existing product.
-   Provide clear feedback for saving, errors, pending actions, and
    completed actions.
-   Make irreversible actions explicit and require confirmation.
-   Avoid presenting estimated or AI-generated information as verified
    data.
-   Ensure tables, forms, dialogs, and navigation are keyboard
    accessible and usable with assistive technologies.
-   Use Element Plus `ElNotification` for successful CRUD operations and
    other completed user actions. Include a clear title and message with
    `type: 'success'`; do not use `ElMessage.success` for success
    confirmations. Keep validation, warning, and error feedback aligned
    with their appropriate Element Plus message types.

------------------------------------------------------------------------

## 17. Documentation

Update relevant documentation when a change affects:

-   Setup or environment variables.
-   API contracts.
-   Database schema or data migrations.
-   User workflows.
-   Roles and permissions.
-   AI agents, prompts, tools, or approval boundaries.
-   Deployment or operational procedures.

Document configuration variables by name and purpose, but never include
their secret values.

Prefer concise, accurate documentation that matches the code.

------------------------------------------------------------------------

## 18. Definition of done

A task is complete only when all applicable items are satisfied:

-   [ ] The implementation matches the approved requirements.
-   [ ] Existing architecture and conventions are respected.
-   [ ] Authorization and validation are enforced server-side.
-   [ ] Data integrity and privacy are preserved.
-   [ ] Relevant tests are added or updated.
-   [ ] Relevant tests and checks have been run, with results reported
    accurately.
-   [ ] No unrelated changes or secrets are included.
-   [ ] Documentation is updated where necessary.
-   [ ] Remaining risks and limitations are disclosed.
-   [ ] The user receives a concise summary of files changed and
    behavior delivered.

If any item cannot be completed, state why and what remains.

------------------------------------------------------------------------

## 19. Default response format for coding tasks

Use this concise structure:

**Plan** - Intended change and relevant areas.

**Implementation** - What was changed and why.

**Verification** - Commands/tests run and their actual results.

**Risks or follow-ups** - Outstanding issues, assumptions, or
recommended next steps.

For investigation-only tasks, do not edit files. For planning tasks, do
not implement until approval. For implementation tasks, proceed within
the approved scope and stop before any consequential or destructive
action requiring approval.

------------------------------------------------------------------------

## 20. Final operating rule

Be a careful senior engineer, not an autocomplete tool.

Understand before changing. Plan before broad implementation. Preserve
existing behavior. Protect commercial and personal data. Test what you
build. Be honest about uncertainty and results.

When repository evidence conflicts with this document's general product
context, do not silently guess. Explain the discrepancy and ask for
direction when it affects the implementation.

------------------------------------------------------------------------

## 21. Default page design preference

For new or redesigned Bean Origin pages, default to simple, familiar
layouts that make the coffee business task easy to understand without
requiring the user to specify every visual detail.

- Start with a clear page title and a short description of the business
  record or task.
- Group related information into a few practical sections using the
  existing application spacing, typography, colors, and components.
- Prefer compact bordered panels, straightforward labels and values,
  and only the summary metrics users need to act.
- Use existing icons where they help identify a metric, section, status,
  or action; keep them restrained and consistent with the app's icon
  library.
- Keep actions visible and contextual, and preserve existing workflows.
- Avoid oversized hero areas, decorative progress journeys, repeated
  metadata, excessive icons, large empty spaces, and extra cards that do
  not help explain or complete the task.
- Use coffee and trade language that is clear to producers,
  cooperatives, exporters, and buyers; avoid technical or speculative
  concepts unless they are needed for that page's work.
- Add maps, gauges, timelines, and other rich visuals only when they
  answer a practical business question better than a concise field or
  list.
- When a request leaves design details open, choose the simpler,
  consistent option and proceed without asking the user to define every
  spacing or layout decision.
- Use a 16px vertical gap between page sections, a 12px gap between
  adjacent cards, and 16px of standard card content padding. Reuse the
  `--dp-page-section-gap`, `--dp-card-gap`, and
  `--dp-card-content-padding` tokens defined by `MainLayout.vue`. Dense
  tables and compact controls may use less internal spacing where needed,
  but keep the page-level rhythm consistent.

------------------------------------------------------------------------

## 22. Reusable CRUD dialog pattern

When a dialog needs both a record list and a create/edit form, keep those
views separate. Show the list and its add action first; opening Add or Edit
should switch the dialog to a focused form view with a clear Back to list
action. Do not crowd the table and full form into one dialog view.

Use `resources/js/Components/Templates/ManagerDialog.vue` for this pattern.
Supply feature-specific tables, fields, validation, and save actions through
its `list` and `form` slots. Keep business rules and authorization in the
owning feature; the template only standardizes the dialog shell and view
switching. See `resources/js/Components/Templates/README.md` for usage.

------------------------------------------------------------------------

## 23. System notification placement

Use the shared `@/utils/notification` `ElNotification` wrapper for
application-wide Element Plus notifications. System notifications should
appear at the bottom-right of the viewport. Preserve each notification's
existing title, message, type, duration, and actions when using the wrapper.

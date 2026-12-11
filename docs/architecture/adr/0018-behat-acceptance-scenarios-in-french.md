# ADR 0018: Behat Acceptance Scenarios in French, Run Against the Kernel

- **Status**: Accepted
- **Date**: 2026-12-01
- **Origin**: Issue #14 (ADESS ecosystem)

---

## Context

The ADESS ecosystem is specified by business flows (account validation, missions, attestations,
exercises...) that span several use cases and are read by non-developers. PHPUnit API tests check one
endpoint and its status codes; nothing documents and checks a flow end-to-end in the language of the
association.

## Decision

1. Acceptance scenarios are written with **Behat 4**, in **French** (`# language: fr`), under
   `features/<module>/*.feature`, one feature per user story, tagged with the module (`@identite`...).
2. They run against the Symfony kernel in the `test` environment through
   `friends-of-behat/symfony-extension` (no HTTP server, no browser). Contexts live in
   `tests/Behat/Context/` and are services of the test container (`config/services.yaml`, `when@test`).
3. `ApiContext` sends JSON requests and asserts on the response; values captured with « je mémorise … sous
   … » are reused with `{name}`. `DatabaseContext` truncates every table before each scenario. Business
   `Given` steps go through the application whenever possible.
4. `make behat` runs them; `make test`, the pre-commit hook and the CI run them after PHPUnit.

## Consequences

### Positive

- Each user story has an executable, readable specification of its business flow, in French.
- Scenarios are fast and deterministic: no server, external services are faked.

### Negative

- The bundle is registered by hand in `config/bundles.php`: its recipe lives in `recipes-contrib`,
  which this project does not allow.

## Alternatives Considered

| Option                     | Verdict                                                |
| -------------------------- | ------------------------------------------------------ |
| PHPUnit only               | Rejected: flows are not readable by the association    |
| Behat + Mink + real server | Rejected: slower; the kernel browser covers Twig pages |

# ADR 0026: Private Space of an Organisation Separate from Its Administrative Record

- **Status**: Proposed
- **Date**: 2026-12-23
- **Origin**: issue #128; LOT 01 step 4, requirements GC-01 and GC-02. Extends ADR 0023 and ADR 0025.

---

## Context

Member organisations are attached to a national association, which admits them, verifies their
situation and decides their eligibility to ADESS Global Crisis. Each one also needs a private space
that nobody else reads: another organisation, a volunteer, an administrator or International.

Until now every right came from a habilitation in a structure, and an administrator of the structure
holds the widest one. Making an organisation a kind of structure would have opened its content to
the administrators of the association.

## Decision

An organisation is an entity of its own (`App\Domain\Entity\Organisation`), not a structure. It has
two doors and a one-way slot, all in `App\Application\Service\Organisation\OrganisationAccessControl`:

- `record()` and `administered()`: the **administrative record**, for the administrators of the
  association and for the holder of the power `Power::DecideEligibility`;
- `space()`: the **private space**, for the holders of an `OrganisationAccess` in force, while the
  organisation is admitted. No habilitation, mandate, platform role or exceptional access opens it.

- `slot()`: the administrators of the association leave a suggestion in the space of an admitted
  organisation (issue #132). They get back what they sent, and never what becomes of it.

- `App\Application\Service\Report\CollectiveFigures`: the only way out towards a collective report
  (issue #137). It counts an indicator only if the organisation expressly allowed it, stores nothing,
  and gives totals without names.

Rules that follow:

- Apart from this slot, any use case that reads or writes content of an organisation goes through `space()`, never through
  `AccessControl` alone. A closed door answers 404.
- An access is personal, ends on a stated day, is granted by the association and accepted by the
  person. Asking for it, granting it and accepting it are done by different people.
- The eligibility is read through `EligibilityConditions::isEligible()`: a decision was taken, and
  its conditions are still met. It does not open Global Crisis (`Component::GlobalCrisis`).

## Consequences

### Positive

- The separation is held in one place and tested once per kind of outsider.
- The next features of the space (LOT 04) inherit it by loading the organisation through `space()`.

### Negative

- Nobody in the association can help an organisation inside its space: an exceptional access covers
  structures only.
- The association sees who has an access, since it grants them.

## Alternatives Considered

| Option                                                 | Verdict                                                                                   |
| ------------------------------------------------------ | ----------------------------------------------------------------------------------------- |
| A third type of structure                              | Rejected: habilitations and exceptional accesses would open the content to administrators |
| New roles in `HabilitationRole`                        | Rejected: roles are nested and carry no end date nor acceptance                           |
| Representative grants accesses without the association | Rejected: GC-02 says the representative asks for them                                     |

# ADR 0023: Administering the Platform Grants No Business Right

- **Status**: Proposed
- **Date**: 2026-12-08
- **Origin**: LOT 01, step 2 (confidentiality); ADESS functional clarifications of 8 December 2026,
  § 4 "Administration et confidentialité"

---

## Context

`AccessControl::roleIn()` treated a platform administrator as the administrator of **every**
structure. Through the nested roles (admin ⊃ coordinator ⊃ member), they read every confidential
knowledge article, study, exercise, RETEX, draft publication and media of every national
association, and the Brain bypassed its own coordinator check for them.

ADESS asked for the opposite:

- the general administration of the ecosystem confers no automatic right to use confidential
  information;
- business authorisations stay distinct from administrative responsibilities;
- information reserved to members is open only to holders of a valid membership;
- belonging to one national association opens nothing inside the others.

## Decision

1. **Business rights come from habilitations only.** `AccessControl::roleIn()`, `has()`,
   `require()`, `supervises()` and `readableStructures()` read the actor's habilitation and nothing
   else. Every content service (`KnowledgeAccess`, `StudyAccess`, `ExerciseAccess`,
   `ProjectAccess`, `MissionAccess`, `PublicationAccess`), the Brain and the media library use them.
2. **Administrative rights are explicit.** `hasAdministrativeRight()` / `requireAdministrativeRight()`
   add the platform administrator to the role in the structure. They are used only where the act
   is administrative and opens no content: granting, revoking and listing habilitations, reading the
   decision history, reading the AI usage of a structure. Platform-wide acts keep
   `platformAdmin()` (accounts, structures, common referentials, AI budgets).
3. **"Members" means a valid membership.** The `members` diffusion level is readable by holders of a
   habilitation in at least one structure (`AccessControl::isNetworkMember()`), not by any active
   account (provisional rule; step 3 separates membership from habilitation).
4. **Validating is not authorising diffusion** (ADESS, intermediate validation of step 2). A
   `members` or `public` article is read outside its structure only once an administrator of the
   structure has expressly authorised its diffusion (`KnowledgeArticle::effectiveLevel()`); until
   then it stays inside the structure. The authorisation is cancelled when the level changes, can
   be withdrawn, and every decision is kept (`ArticleDecision`, append-only, with its scope).
   Processing by an AI provider needs its own authorisation, on a public article only.
5. **Nobody grants themselves an access.** `GrantHabilitation` refuses an actor granting or
   changing their own habilitation (403), platform administrators included; another administrator
   must do it, and the grant is recorded in the decision history. The full exceptional access
   (justified request, prior approval by a distinct competent person, precise scope, 24 hours at
   most, automatic withdrawal, early revocation, renewal by a new authorisation, trace of the
   accesses made) comes with LOT 01, step 5.

```php
// content: the habilitation only
$this->accessControl->require($actor, $structureId, HabilitationRole::Coordinator);
// administration: the habilitation, or administering the platform
$this->accessControl->requireAdministrativeRight($actor, $structureId, HabilitationRole::Admin);
```

## Consequences

### Positive

- A platform administrator without habilitation gets 404 on every confidential resource, like any
  outsider; their administrative functions are unchanged.
- The rule is enforced in one class, shared by the API and the web pages.
- A new use case is confidential by default: it must opt in to the administrative variant.

### Negative

- A structure administrator still reads its `restricted` articles through the nested roles: the
  separation of business authorisations inside a structure is LOT 01, step 5.
- An exceptional access is not yet justified nor limited in time (step 5): until then a platform
  administrator who needs a structure's content must be granted a habilitation by another
  administrator.
- The structure administrator as the person who authorises diffusion is provisional; finer
  authorisations (international diffusion, several responsibilities) come with step 5.
- Articles validated before this change are no longer diffused outside their structure until an
  administrator authorises them (migration `Version20261209155839`).

## Alternatives Considered

| Option                                                                     | Verdict                                                                                                                |
| -------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| Keep the override and filter confidential levels only in `KnowledgeAccess` | Rejected: studies, exercises, RETEX and media would stay open, and every new service would have to remember the filter |
| A separate "break-glass" role for the platform administrator               | Deferred to step 5: needs a justification, a duration and an approver, which are not yet decided                       |

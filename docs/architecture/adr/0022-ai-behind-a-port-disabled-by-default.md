# ADR 0022: AI Behind a Port, Disabled by Default, Under Human Validation

- **Status**: Accepted
- **Date**: 2026-12-01
- **Origin**: Issues #38 and #39 (ADESS ecosystem)

---

## Context

Coordinators want help from language models (for example a summary of a knowledge article), but
the platform must not depend on one provider, must keep working without any AI, and must never
publish machine-written content that no human has checked. Usage costs money and has to be capped.

## Decision

1. **One Domain port**, `App\Domain\Port\Ai\LanguageModelInterface::complete(Prompt): Completion`.
   A `Completion` carries the text, the provider that answered and the usage units it cost.
   Failures and the disabled state surface as `LanguageModelUnavailableException` (422, explicit
   message); nothing else in the platform depends on AI.
2. **Adapters by technology** in `src/Infrastructure/Ai/`:
   - `Disabled/DisabledLanguageModel`: the **default** (`AI_PROVIDER=disabled`);
   - `OpenAiCompatible/OpenAiCompatibleLanguageModel`: any provider speaking the "chat completions"
     protocol, hosted or self-hosted (`AI_BASE_URL`, `AI_MODEL`, `AI_API_KEY`);
   - `ConfiguredLanguageModel` picks one from `AI_PROVIDER` (an unknown value means disabled).
     Another protocol is another sibling folder.
3. **Proposals only.** A model answer is stored as an `AiSuggestion` (`proposed`). A human accepts or
   rejects it; an accepted summary goes into the article's **draft**, which then goes through the
   qualification workflow again (ADR 0011, issue #31).
4. **Budget per structure** (issue #39): each structure has a monthly budget in usage units; every
   call is written to a usage log, and a request is refused (422) once the month's budget is spent.
   Since issue #96, AI processing also needs an **express activation per structure** by a platform
   administrator (traced in the usage log), and the estimated cost of the text sent is checked
   against the balance **before** sending, so that a request never exceeds the budget.
5. Tests bind the port to `tests/Support/FakeLanguageModel`, disabled by default like production.

## Consequences

### Positive

- No provider lock-in; AI can be switched off at any time without breaking a feature.
- No AI output reaches readers without two human checks (acceptance, then qualification).

### Negative

- Prompts are sent to the configured provider: only articles the requester may edit are sent, and
  the operator chooses a provider compatible with the confidentiality of the content.

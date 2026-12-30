# ADR 0019: Web Presentation with Symfony UX, Next to API Platform

- **Status**: Accepted
- **Date**: 2026-12-01
- **Origin**: Issue #15 (ADESS ecosystem)

---

## Context

The template exposes HTTP only through API Platform resources (ADR 0004). The ADESS ecosystem is used
daily by volunteers and administrators through web pages (back office, ADESS Connect, Knowledge...)
in several languages. Building a separate single-page application would double the stack and the
team's skills; server-rendered pages with Symfony UX keep a single PHP codebase.

## Decision

1. A second presentation adapter lives in `src/Infrastructure/Presentation/Web/`:
   - `Controller/<Feature>/<Action>Controller.php`: **invokable controllers** extending
     `AbstractController`, routed with `#[Route]`. Like API Platform processors, they only convert
     the request into a use case `Request`, call the use case and render the response: **no business
     decision**. Business exceptions are caught only to turn them into a flash message or a form error.
   - `Form/<Feature>/`: Symfony Form types building plain DTOs, never entities.
   - `Component/`: Twig and Live Components (`symfony/ux-twig-component`, `symfony/ux-live-component`).
     A Live Component calls use cases like a controller does.
2. The frontend uses **AssetMapper** (no Node build), **Stimulus** and **Turbo** (`symfony/ux-turbo`).
3. Every page is **localised**: routes are imported with a `/fr` and `/en` prefix
   (`config/routes.yaml`), texts live in `translations/messages.<locale>.yaml`, French is the default
   and fallback language. `/` redirects to the visitor's preferred language.
   Turbo ignores a page answered to a form with a 200: `EventListener/TurboFormResponseListener` answers
   it with a 422, the status Turbo displays, on every screen. Other clients keep the 200.
4. Pages are tested with `WebTestCase` (`tests/Web/`) and with the French Behat steps of `WebContext`
   (ADR 0018).

## Consequences

### Positive

- One codebase serves both the JSON API (integrations, mobile) and the web interface.
- Use cases are shared: a rule is enforced the same way on both channels.
- Interactive screens (live search, filters) without a JavaScript build chain.

### Negative

- Two presentation adapters to keep in sync for features that exist on both channels.
- `try/catch` is allowed in web controllers, only to render a business error to the user.

## Alternatives Considered

| Option                     | Verdict                                              |
| -------------------------- | ---------------------------------------------------- |
| SPA (React/Vue) on the API | Rejected: second stack, build chain, duplicated i18n |
| Twig without UX            | Rejected: no live search or partial updates          |
| Webpack Encore             | Rejected: Node build not needed with AssetMapper     |

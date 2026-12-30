# ADR 0021: Scheduled Jobs and Digest Emails

- **Status**: Accepted
- **Date**: 2026-12-01
- **Origin**: Issue #29 (ADESS ecosystem)

---

## Context

Some work is not triggered by a request: the periodic digest of unread notifications, which must
respect each member's frequency and quiet hours, and the reminders of missions due soon. We need
recurring jobs, emails, and a way to test both without waiting for the clock.

## Decision

1. **Each job is a use case** (`SendDigests`, `RemindDueMissions`) exposed by a console command
   (`app:notifications:send-digests`, `app:missions:remind-due`) in `Infrastructure/Console/`. The
   commands can be run by hand or by cron.
2. **Symfony Scheduler** triggers them: `Infrastructure/Scheduler/Symfony/MainSchedule` sends a
   `RunCommandMessage` every hour (digests) and every morning at 07:00 UTC (reminders). It is stateful
   (cache) and only replays the last missed run. Run it with
   `bin/console messenger:consume scheduler_default`; `bin/console debug:scheduler` lists the jobs.
3. **Emails go through a port** (`Domain/Port/Mailer/DigestMailerInterface`), implemented with Symfony
   Mailer and a Twig template, in the member's language. `MAILER_DSN` defaults to `null://null`; the
   development stack adds Mailpit (`compose.override.yaml`). The sender is `MAILER_SENDER`.
4. **Time comes from the Clock port**: tests freeze it with `Clock::set(new MockClock(...))` and check
   the emails with the Mailer assertions; Behat runs the commands with « j'exécute la commande ».
5. Jobs are **idempotent**: a digest updates `lastDigestAt`, a reminder marks the participation
   `remindedAt`, so a replayed run sends nothing twice.

## Consequences

- One more process to run in production (the scheduler consumer), besides PHP-FPM/FrankenPHP:
  the `scheduler` service of `compose.prod.yaml`.
- Quiet hours are UTC hours until members have a time zone.

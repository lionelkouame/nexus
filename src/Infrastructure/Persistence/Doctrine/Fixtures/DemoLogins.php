<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Domain\Port\Clock\ClockInterface;
use App\Infrastructure\Security\Totp\Rfc6238OneTimePassword;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\When;

/**
 * Who can sign in with the demo data, read from what is loaded: the page follows make fixtures as
 * well as make fixtures-demo. Only the addresses of the demo are read, and this class is not even
 * registered in production: nobody else can list accounts without being signed in.
 */
#[When('dev')]
#[When('test')]
final readonly class DemoLogins
{
    /** Groups that are not named after a structure: translation keys under demo_logins.group. */
    public const string GUIDED = 'guided';
    public const string PLATFORM = 'platform';
    public const string ORGANISATIONS = 'organisations';
    public const string WITHOUT_ROLE = 'without_role';
    public const string REFUSED = 'refused';

    private const array GUIDED_PATH = [
        DemoDirectory::ADMIN, DemoDirectory::STRUCTURE_ADMIN, DemoDirectory::COORDINATOR, DemoDirectory::REVIEWER, DemoDirectory::VOLUNTEER, DemoDirectory::PRESIDENT,
        DemoDirectory::BELGIAN_ADMIN, DemoDirectory::REPRESENTATIVE, DemoDirectory::ORGANISATION_USER, DemoDirectory::OTHER_REPRESENTATIVE, DemoDirectory::APPLICANT, DemoDirectory::PENDING,
    ];

    /** Seconds during which a code of an authenticator application is the current one. */
    private const int CODE_PERIOD = 30;

    /** One line per role held, the most powerful first; accounts without any role have one line too. */
    private const string QUERY = <<<'SQL'
        SELECT a.email, a.display_name, a.status, a.platform_admin, a.totp_secret IS NOT NULL AS second_factor, r.kind, r.place, r.label
        FROM accounts a
        LEFT JOIN (
            SELECT m.account_id, 'structure' AS kind, s.name AS place,
                   CASE WHEN m.status = 'active' THEN 'habilitation.roles.' || COALESCE(h.role, 'member') ELSE 'membership.status.' || m.status END AS label,
                   CASE WHEN m.status <> 'active' THEN 9 WHEN h.role = 'admin' THEN 0 WHEN h.role = 'coordinator' THEN 1 ELSE 3 END AS position
            FROM memberships m
            JOIN structures s ON s.id = m.structure_id
            LEFT JOIN habilitations h ON h.account_id = m.account_id AND h.structure_id = m.structure_id
            UNION ALL
            SELECT d.account_id, 'structure', s.name, 'mandate.function.' || d.held_function, 2
            FROM mandates d
            JOIN structures s ON s.id = d.structure_id
            WHERE d.basis = 'acts_in_force' AND d.ended_at IS NULL AND d.starts_on <= :today AND (d.ends_on IS NULL OR d.ends_on >= :today)
            UNION ALL
            SELECT o.account_id, 'organisation', g.name,
                   CASE WHEN o.status <> 'active' THEN 'organisation.access_status.' || o.status WHEN o.ends_on < :today THEN 'organisation.access_status.expired' ELSE 'organisation.role.' || o.role END,
                   CASE WHEN o.status <> 'active' OR o.ends_on < :today THEN 9 WHEN o.role = 'representative' THEN 4 ELSE 5 END
            FROM organisation_accesses o
            JOIN organisations g ON g.id = o.organisation_id
        ) r ON r.account_id = a.id
        WHERE a.email LIKE '%@adess.demo'
        ORDER BY r.position NULLS LAST, r.place, a.display_name
        SQL;

    public function __construct(
        private Connection $connection,
        private ClockInterface $clock,
    ) {}

    /**
     * The guided path first, then each structure, the organisations, and who cannot sign in.
     *
     * @return array<string, non-empty-list<DemoLogin>> by name of structure, or by one of the constants
     */
    public function groups(): array
    {
        $accounts = [];
        $kinds = [];
        foreach ($this->connection->fetchAllNumeric(self::QUERY, ['today' => $this->clock->now()->format('Y-m-d')]) as [$email, $name, $status, $admin, $secondFactor, $kind, $place, $label]) {
            if (!\is_string($email) || !\is_string($name) || !\is_string($status)) {
                continue;
            }
            $roles = $accounts[$email]->roles ?? [];
            if (\is_string($place) && \is_string($label)) {
                $roles[] = ['place' => $place, 'label' => $label];
                $kinds[$email] ??= 'organisation' === $kind ? self::ORGANISATIONS : $place;
            }
            $accounts[$email] = new DemoLogin($email, $name, $status, true === $admin, true === $secondFactor, $roles);
        }

        $first = [self::GUIDED => [], self::PLATFORM => []];
        $last = [self::ORGANISATIONS => [], self::WITHOUT_ROLE => [], self::REFUSED => []];
        $structures = [];
        foreach ($accounts as $email => $login) {
            if (\in_array($email, self::GUIDED_PATH, true)) {
                $first[self::GUIDED][] = $login;
            } elseif ('active' !== $login->status) {
                $last[self::REFUSED][] = $login;
            } elseif ($login->platformAdmin) {
                $first[self::PLATFORM][] = $login;
            } elseif (null === ($kind = $kinds[$email] ?? null)) {
                $last[self::WITHOUT_ROLE][] = $login;
            } elseif (self::ORGANISATIONS === $kind) {
                $last[self::ORGANISATIONS][] = $login;
            } else {
                $structures[$kind][] = $login;
            }
        }
        usort($first[self::GUIDED], static fn (DemoLogin $a, DemoLogin $b): int => array_search($a->email, self::GUIDED_PATH, true) <=> array_search($b->email, self::GUIDED_PATH, true));
        ksort($structures);

        return array_filter([...$first, ...$structures, ...$last], static fn (array $logins): bool => [] !== $logins);
    }

    /**
     * The code that the authenticator application of this demo account would show, or null when it
     * does not have the public key of the demo. A code is used once: just after a first sign-in, the
     * next one is given, which is accepted slightly in advance.
     */
    public function secondFactorCode(string $accountId): ?string
    {
        $used = $this->connection->fetchOne("SELECT last_totp_step FROM accounts WHERE id = :id AND totp_secret = :secret AND email LIKE '%@adess.demo'", ['id' => $accountId, 'secret' => DemoSecondFactor::SECRET]);
        if (!is_numeric($used)) {
            return null;
        }
        $current = intdiv($this->clock->now()->getTimestamp(), self::CODE_PERIOD);

        return Rfc6238OneTimePassword::code(Rfc6238OneTimePassword::base32Decode(DemoSecondFactor::SECRET), min(max($current, (int) $used + 1), $current + 1));
    }
}

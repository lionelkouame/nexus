<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Account\ReviewAccount\ReviewAccountRequest;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountUseCase;
use App\Domain\Entity\Account;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Security\PasswordHasherInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Account\PlainPassword;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;

/**
 * Opens the accounts of the volume data and finds who holds a role in a structure. The password of
 * the demo is hashed once for everybody: hashing is slow by design, and there are many accounts.
 */
final class Crew
{
    private ?PasswordHash $password = null;

    /** @var array<string, string> identifiers already found, by address or code: they never change */
    private array $known = [];

    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly AccountRepositoryInterface $accounts,
        private readonly PasswordHasherInterface $passwordHasher,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
        private readonly ReviewAccountUseCase $review,
    ) {}

    /**
     * A person signs up; their account waits for a validation.
     *
     * @throws DomainException
     */
    public function signUp(string $email, string $name, string $language = 'fr'): string
    {
        $this->password ??= $this->passwordHasher->hash(new PlainPassword(DemoDirectory::PASSWORD));
        $account = Account::register(AccountId::make($this->idGenerator->generate()), new EmailAddress($email), new Label($name, 100), $this->password, new LanguageCode($language), $this->clock->now());
        $this->accounts->save($account);

        return $account->id()->value();
    }

    /**
     * An account validated by the administrator of the platform.
     *
     * @throws DomainException
     */
    public function open(string $email, string $name, string $language = 'fr'): string
    {
        $id = $this->signUp($email, $name, $language);
        $this->review->execute(new ReviewAccountRequest($this->id(DemoDirectory::ADMIN), $id, 'validate'));

        return $id;
    }

    /**
     * @throws DomainException
     */
    public function id(string $email): string
    {
        return $this->known[$email] ??= $this->directory->account($email);
    }

    /**
     * @throws DomainException
     */
    public function structure(string $code): string
    {
        return $this->known[$code] ??= $this->directory->structure($code);
    }

    /**
     * The administrator of the structure, known from the guided path where there is one.
     *
     * @throws DomainException
     */
    public function admin(string $code): string
    {
        return $this->id(match ($code) {
            'ADESS-FR' => DemoDirectory::STRUCTURE_ADMIN,
            'ADESS-BE' => DemoDirectory::BELGIAN_ADMIN,
            default => Cast::person($code, Cast::ADMIN),
        });
    }

    /**
     * The coordinators of the structure, in turn.
     *
     * @throws DomainException
     */
    public function coordinator(string $code, int $turn = 0): string
    {
        $coordinators = [Cast::person($code, Cast::COORDINATOR), Cast::person($code, Cast::SECOND_COORDINATOR)];

        return $this->id(Cast::pick('ADESS-FR' === $code ? [DemoDirectory::COORDINATOR, ...$coordinators, DemoDirectory::REVIEWER] : $coordinators, $turn));
    }

    /**
     * @throws DomainException
     */
    public function president(string $code): string
    {
        return $this->id('ADESS-FR' === $code ? DemoDirectory::PRESIDENT : Cast::person($code, Cast::PRESIDENT));
    }

    /**
     * A member who had joined on that day; the volunteer of the guided path comes back often.
     *
     * @throws DomainException
     */
    public function member(string $code, int $turn, int $day = 0): string
    {
        return $this->id('ADESS-FR' === $code && 0 === $turn % 6 ? DemoDirectory::VOLUNTEER : Cast::pick(Cast::membersOn($code, $day), $turn));
    }
}

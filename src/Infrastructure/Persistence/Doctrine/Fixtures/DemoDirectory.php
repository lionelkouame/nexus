<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Structure\GetStructure\GetStructureRequest;
use App\Application\UseCase\Structure\GetStructure\GetStructureUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\ValueObject\Shared\EmailAddress;

/**
 * Who and what the demo data is about: accounts and structures shared by the fixtures, looked up
 * by their natural keys (e-mail, structure code).
 */
final readonly class DemoDirectory
{
    /** The small set of the guided path, without the volume (make fixtures-demo). */
    public const string GROUP = 'demo';

    public const string PASSWORD = 'demo-adess-2026';

    public const string ADMIN = 'admin@adess.demo';
    public const string COORDINATOR = 'chloe@adess.demo';
    public const string STRUCTURE_ADMIN = 'marc@adess.demo';
    public const string REVIEWER = 'remi@adess.demo';
    public const string VOLUNTEER = 'lea@adess.demo';
    public const string BELGIAN_ADMIN = 'sofie@adess.demo';
    public const string APPLICANT = 'nina@adess.demo';
    public const string PENDING = 'paul@adess.demo';
    public const string PRESIDENT = 'paule@adess.demo';
    public const string REPRESENTATIVE = 'olga@adess.demo';
    public const string ORGANISATION_USER = 'omar@adess.demo';
    public const string OTHER_REPRESENTATIVE = 'bruno@adess.demo';

    public function __construct(
        private AccountRepositoryInterface $accounts,
        private GetStructureUseCase $getStructure,
    ) {}

    /**
     * @throws DomainException
     */
    public function account(string $email): string
    {
        return ($this->accounts->findByEmail(new EmailAddress($email)) ?? throw new \LogicException('Unknown demo account.'))->id()->value();
    }

    /**
     * @throws DomainException
     */
    public function structure(string $code): string
    {
        return $this->getStructure->execute(new GetStructureRequest($code, true))->readModel->id;
    }

    public static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Symfony;

use App\Domain\Exception\InvalidValueException;
use App\Domain\Port\Security\PasswordHasherInterface;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Account\PlainPassword;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;

final readonly class SymfonyPasswordHasher implements PasswordHasherInterface
{
    public function __construct(
        private PasswordHasherFactoryInterface $factory,
    ) {}

    /**
     * @throws InvalidValueException
     */
    public function hash(PlainPassword $password): PasswordHash
    {
        return new PasswordHash($this->factory->getPasswordHasher(SecurityUser::class)->hash($password->value()));
    }

    public function verify(PasswordHash $hash, #[\SensitiveParameter] string $password): bool
    {
        return $this->factory->getPasswordHasher(SecurityUser::class)->verify($hash->value(), $password);
    }
}

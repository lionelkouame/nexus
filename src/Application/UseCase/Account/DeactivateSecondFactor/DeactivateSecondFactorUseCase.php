<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\DeactivateSecondFactor;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\Service\Security\SecondFactorCheck;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountAlreadyExistsException;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\Account\InvalidSecondFactorException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\ReadModel\Account\AccountDetails;

/**
 * A person deactivates their second factor, proving it with a valid code. An administrative
 * account (platform or structure) and a person who holds a power, by mandate or by delegation,
 * are bound to it: they do not deactivate it (complement of 14 December 2026, Q4).
 *
 * @implements UseCaseInterface<DeactivateSecondFactorRequest, DeactivateSecondFactorResponse>
 */
final readonly class DeactivateSecondFactorUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private SecondFactorCheck $check,
        private CompetentAuthority $authority,
    ) {}

    /**
     * @param DeactivateSecondFactorRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws InvalidSecondFactorException
     * @throws IdentityChecksSuspendedException
     */
    public function execute(UseCaseRequestInterface $request): DeactivateSecondFactorResponse
    {
        $account = $this->accessControl->actor($request->actorId);
        if ($this->accessControl->isAdministrative($account) || $this->authority->holdsAnyPower($account)) {
            throw ActionNotAllowedException::secondFactorMandatory();
        }
        $this->check->verify($account, $request->code);
        $account->removeSecondFactor();
        try {
            $this->accounts->save($account);
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }

        return new DeactivateSecondFactorResponse(AccountDetails::fromAccount($account));
    }
}

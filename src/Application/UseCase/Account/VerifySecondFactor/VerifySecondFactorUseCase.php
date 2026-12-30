<?php

declare(strict_types=1);

namespace App\Application\UseCase\Account\VerifySecondFactor;

use App\Application\Service\Security\AccessControl;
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
 * At sign-in, after the password: the person gives a code of their authenticator application,
 * or a recovery code. A code is accepted once.
 *
 * @implements UseCaseInterface<VerifySecondFactorRequest, VerifySecondFactorResponse>
 */
final readonly class VerifySecondFactorUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private AccountRepositoryInterface $accounts,
        private SecondFactorCheck $check,
    ) {}

    /**
     * @param VerifySecondFactorRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws InvalidSecondFactorException
     * @throws IdentityChecksSuspendedException
     */
    public function execute(UseCaseRequestInterface $request): VerifySecondFactorResponse
    {
        $account = $this->accessControl->actor($request->actorId);
        $this->check->verify($account, $request->code);
        try {
            $this->accounts->save($account);
        } catch (AccountAlreadyExistsException) {
            throw new \LogicException('An existing account cannot conflict with itself.');
        }

        return new VerifySecondFactorResponse(AccountDetails::fromAccount($account));
    }
}

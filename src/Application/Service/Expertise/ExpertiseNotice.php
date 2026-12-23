<?php

declare(strict_types=1);

namespace App\Application\Service\Expertise;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Notification;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;

/**
 * Tells the person who asked that their request moved, while they still represent the organisation.
 * The notification names the organisation and nothing of the request.
 */
final readonly class ExpertiseNotice
{
    public function __construct(
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private AccountRepositoryInterface $accounts,
        private NotificationRepositoryInterface $notifications,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @throws OrganisationNotFoundException
     * @throws AccountNotFoundException
     * @throws InvalidValueException
     */
    public function moved(ExpertiseRequest $request, \DateTimeImmutable $now): void
    {
        $organisation = $this->organisations->get($request->organisationId());
        $account = $this->accounts->get($request->submittedBy());
        if ($account->isActive() && $this->access->represents($account, $organisation)) {
            $this->notifications->save(new Notification(NotificationId::make($this->idGenerator->generate()), $account->id(), NotificationType::ExpertiseUpdated, $organisation->name()->value(), $now));
        }
    }
}

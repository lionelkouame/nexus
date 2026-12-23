<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Improvement;

use App\Application\Service\Improvement\PlanAccess;
use App\Application\Service\Improvement\PlanEvolutions;
use App\Application\Service\Improvement\PlanJournal;
use App\Application\Service\Improvement\PlanPresenter;
use App\Application\Service\Improvement\PlanReferences;
use App\Application\Service\Improvement\PlanReminders;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\ActionProof;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanActionNotFoundException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\MandateRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\PlanReminderRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Improvement\ActionProofId;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\AccessRegisters;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Olga represents the organisation, Omar is in charge of the action, Lina only has an access.
 */
final class AdvancePlanActionUseCaseTest extends TestCase
{
    /** @var list<PlanEventKind> */
    private array $events = [];

    public function testThePersonInChargeCarriesOutAndTheRepresentativeVerifies(): void
    {
        $action = self::action();
        $useCase = $this->useCase($action, [new ActionProof(ActionProofId::make('p'), $action->id(), 1, new Label('Plan fictif'), AccountId::make('omar'), new \DateTimeImmutable('2026-12-23'))]);
        $useCase->execute(new AdvancePlanActionRequest('omar', 'a', 'start'));
        $useCase->execute(new AdvancePlanActionRequest('omar', 'a', 'declare'));
        try {
            $useCase->execute(new AdvancePlanActionRequest('omar', 'a', 'close'));
            self::fail('The person in charge closed the action.');
        } catch (ActionNotAllowedException) {
        }
        self::assertSame('verified', $useCase->execute(new AdvancePlanActionRequest('olga', 'a', 'verify'))->readModel->completion);
        $reopened = $useCase->execute(new AdvancePlanActionRequest('olga', 'a', 'reopen', 'Référence modifiée'))->readModel;
        self::assertSame(['none', [false]], [$reopened->completion, array_column($reopened->proofs, 'current')], 'The former proof is kept and no longer counts.');
        $useCase->execute(new AdvancePlanActionRequest('omar', 'a', 'declare'));
        try {
            $useCase->execute(new AdvancePlanActionRequest('olga', 'a', 'verify'));
            self::fail('A proof of the former round was used again.');
        } catch (InvalidPlanException) {
        }
        self::assertSame([PlanEventKind::ActionStarted, PlanEventKind::ActionDeclared, PlanEventKind::ActionVerified, PlanEventKind::ActionReopened, PlanEventKind::ActionDeclared], $this->events);
    }

    #[DataProvider('outsiders')]
    public function testForAnyoneElseTheActionDoesNotExist(string $actor): void
    {
        $this->expectException(PlanActionNotFoundException::class);
        $this->useCase(self::action(), [])->execute(new AdvancePlanActionRequest($actor, 'a', 'start'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function outsiders(): iterable
    {
        yield 'another user of the space' => ['lina'];
        yield 'the administrator of the association' => ['marc'];
    }

    /**
     * @param list<ActionProof> $proofs
     */
    private function useCase(PlanAction $action, array $proofs): AdvancePlanActionUseCase
    {
        $now = new \DateTimeImmutable('2026-12-23');
        $france = StructureId::make('fr');
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(static function (AccountId $id) use ($now): Account {
            $account = Account::register($id, new EmailAddress($id->value().'@adess.test'), new Label(ucfirst($id->value())), new PasswordHash('h'), new LanguageCode('fr'), $now);
            $account->setStatus(AccountStatus::Active);

            return SecondFactor::enrol($account);
        });
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $id): ?Habilitation => 'marc' === $id->value() ? new Habilitation(HabilitationId::make('h'), $id, $france, HabilitationRole::Admin, $id, $now) : null);
        $accessControl = new AccessControl($accounts, $habilitations, ...AccessRegisters::dependencies());

        $organisation = new Organisation(OrganisationId::make('o'), $france, new Label('Organisation fictive'), new Label('FICTIF-001'), AccountId::make('marc'), $now);
        $organisation->admit(new Label('Convention fictive'));
        $accesses = ['olga' => OrganisationAccess::designate(OrganisationAccessId::make('a1'), $organisation->id(), 1, AccountId::make('olga'), new Label('Désignation fictive'), new Day('2027-06-30'), AccountId::make('marc'), $now)];
        foreach (['omar', 'lina'] as $number => $user) {
            $accesses[$user] = OrganisationAccess::request(OrganisationAccessId::make($user), $organisation->id(), $number + 2, AccountId::make($user), new Day('2027-06-30'), AccountId::make('olga'), $now);
            $accesses[$user]->grant($now);
        }
        foreach ($accesses as $access) {
            $access->accept($now);
        }
        $organisations = $this->createStub(OrganisationRepositoryInterface::class);
        $organisations->method('get')->willReturn($organisation);
        $organisations->method('accessesOfAccount')->willReturnCallback(static fn (AccountId $id): array => isset($accesses[$id->value()]) ? [$accesses[$id->value()]] : []);
        $plans = $this->createStub(ImprovementPlanRepositoryInterface::class);
        $plans->method('getAction')->willReturn($action);
        $plans->method('getSuggestion')->willThrowException(PlanSuggestionNotFoundException::withId('s'));
        $plans->method('proofsOf')->willReturn($proofs);
        $plans->method('addEvent')->willReturnCallback(function (PlanEvent $event): void {
            $this->events[] = $event->kind();
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('new-id');
        $validator = $this->createStub(IdValidatorInterface::class);
        $validator->method('isValid')->willReturn(true);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);
        $sources = $this->createStub(WatchedSourceRepositoryInterface::class);
        $control = new OrganisationAccessControl($accessControl, new CompetentAuthority($this->createStub(MandateRepositoryInterface::class), $accounts, $clock), $organisations, $validator, $clock);

        return new AdvancePlanActionUseCase($accessControl, new PlanAccess($control, $organisations, $plans, $validator), $plans, new PlanJournal($plans, new PlanReminders($this->createStub(PlanReminderRepositoryInterface::class), $this->createStub(NotificationRepositoryInterface::class)), $transaction, $ids), new PlanPresenter($control, $organisations, $plans, new PlanReferences($sources), new PlanEvolutions($sources, $plans, $clock), $this->createStub(PlanReminderRepositoryInterface::class), $accounts, $clock), $clock);
    }

    private static function action(): PlanAction
    {
        return new PlanAction(PlanActionId::make('a'), OrganisationId::make('o'), PlanSuggestionId::make('s'), new Label('Plan de continuité'), AccountId::make('omar'), new Day('2027-01-31'), new Label('Plan daté'), null, AccountId::make('olga'), new \DateTimeImmutable('2026-12-23'));
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Improvement;

use App\Application\UseCase\Improvement\RemindImprovementPlans\RemindImprovementPlansRequest;
use App\Application\UseCase\Improvement\RemindImprovementPlans\RemindImprovementPlansUseCase;
use App\Domain\Exception\DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Scheduled every morning (MainSchedule): reminds the people of the organisations of what waits in
 * their improvement plan. The delays are settings of the platform (config/services.yaml).
 */
#[AsCommand(name: 'app:plans:remind', description: 'Remind the people of the organisations of what waits in their improvement plan')]
final readonly class RemindImprovementPlansCommand
{
    public function __construct(
        private RemindImprovementPlansUseCase $useCase,
        #[Autowire(env: 'int:PLAN_REMINDER_WAITING_FIRST')]
        private int $waitingFirst,
        #[Autowire(env: 'int:PLAN_REMINDER_WAITING_SECOND')]
        private int $waitingSecond,
        #[Autowire(env: 'int:PLAN_REMINDER_DUE_EARLY')]
        private int $dueEarly,
        #[Autowire(env: 'int:PLAN_REMINDER_DUE_NEAR')]
        private int $dueNear,
    ) {}

    /**
     * @throws DomainException
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d reminder(s) sent.', $this->useCase->execute(new RemindImprovementPlansRequest($this->waitingFirst, $this->waitingSecond, $this->dueEarly, $this->dueNear))->readModel->processed));

        return 0;
    }
}

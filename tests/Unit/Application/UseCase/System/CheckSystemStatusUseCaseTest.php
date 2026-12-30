<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\System;

use App\Application\UseCase\System\CheckSystemStatus\CheckSystemStatusRequest;
use App\Application\UseCase\System\CheckSystemStatus\CheckSystemStatusUseCase;
use App\Domain\Exception\System\DatabaseUnavailableException;
use App\Domain\Port\System\DatabaseProbeInterface;
use PHPUnit\Framework\TestCase;

final class CheckSystemStatusUseCaseTest extends TestCase
{
    public function testItReportsAHealthySystem(): void
    {
        $readModel = new CheckSystemStatusUseCase(environment: 'test', version: '2.0.0', database: $this->createStub(DatabaseProbeInterface::class))
            ->execute(new CheckSystemStatusRequest())
            ->readModel;

        self::assertSame(CheckSystemStatusUseCase::STATUS_OK, $readModel->status);
        self::assertSame('test', $readModel->environment);
        self::assertSame('2.0.0', $readModel->version);
        self::assertSame('UTC', $readModel->timestamp->getTimezone()->getName());
    }

    public function testASystemWithoutItsDatabaseIsNotHealthy(): void
    {
        $database = $this->createStub(DatabaseProbeInterface::class);
        $database->method('check')->willThrowException(DatabaseUnavailableException::create());

        $this->expectException(DatabaseUnavailableException::class);
        new CheckSystemStatusUseCase('test', '2.0.0', $database)->execute(new CheckSystemStatusRequest());
    }
}

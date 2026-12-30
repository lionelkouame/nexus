<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\EventListener;

use App\Domain\Exception\AlreadyExistException;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\ForbiddenException;
use App\Domain\Exception\InvalidDataException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ServiceUnavailableException;
use App\Domain\Exception\TooManyAttemptsException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * The web pages' counterpart of api_platform.yaml's exception_to_status (ADR 0009,
 * ADR 0019): a business exception a page did not handle becomes an HTTP error
 * page with the status of its category, instead of a 500.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final class BusinessExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof DomainException || str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $status = match (true) {
            $exception instanceof NotFoundException => 404,
            $exception instanceof ForbiddenException => 403,
            $exception instanceof AlreadyExistException => 409,
            $exception instanceof InvalidDataException => 422,
            $exception instanceof TooManyAttemptsException => 429,
            $exception instanceof ServiceUnavailableException => 503,
            default => 500,
        };
        $event->setThrowable(new HttpException($status, $exception->getMessage(), $exception));
    }
}

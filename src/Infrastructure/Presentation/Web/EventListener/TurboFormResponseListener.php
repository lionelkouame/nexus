<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Turbo submits the forms of every page. It follows a redirection and displays an error page, but it
 * drops a page answered with a 200: the person sees nothing happen (issue #150). Such a page (a form
 * to correct, a result, the recovery codes shown once) is answered to Turbo with a 422, the status
 * Turbo displays. Clients other than Turbo keep the original status.
 */
final readonly class TurboFormResponseListener
{
    /** Turbo announces itself with this media type in the Accept header of its form submissions. */
    private const string TURBO = 'text/vnd.turbo-stream.html';

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        if (!$event->isMainRequest() || $request->isMethodSafe() || Response::HTTP_OK !== $response->getStatusCode()) {
            return;
        }
        if (!str_contains($request->headers->get('Accept', ''), self::TURBO)) {
            return;
        }
        // A page, not a Turbo Stream nor a file. The Content-Type of a page may not be set yet.
        if (str_starts_with($response->headers->get('Content-Type', 'text/html'), 'text/html')) {
            $response->setStatusCode(Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }
}

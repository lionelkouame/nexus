<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Symfony;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Two-factor sign-in (issue #95). After the password of an account with a second factor, the
 * session is marked as waiting for it: until a valid code is given, every page leads to the code
 * page and every API call answers 401, except the code check itself and the sign-out.
 */
final readonly class SecondFactorGate
{
    private const string PENDING = '_second_factor_pending';
    private const array OPEN_ROUTES = ['second_factor_challenge', 'logout'];
    public const string API_CHECK = '/api/v1/auth/second-factor';

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {}

    #[AsEventListener(event: LoginSuccessEvent::class)]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof SecurityUser && $user->hasSecondFactor() && $event->getRequest()->hasSession()) {
            $event->getRequest()->getSession()->set(self::PENDING, $user->id());
        }
    }

    /**
     * Runs after the firewall (priority 8), which has loaded the signed-in account.
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$this->isPending($request)) {
            return;
        }
        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        if (\in_array($route, self::OPEN_ROUTES, true) || self::API_CHECK === $request->getPathInfo()) {
            return;
        }
        if (str_starts_with($request->getPathInfo(), '/api/')) {
            $event->setResponse(new JsonResponse(
                ['title' => 'Unauthorized', 'status' => 401, 'detail' => 'A second factor is required: POST '.self::API_CHECK.' with a code.'],
                401,
                ['Content-Type' => 'application/problem+json'],
            ));

            return;
        }
        $event->setResponse(new RedirectResponse($this->urls->generate('second_factor_challenge', ['_locale' => $request->getLocale()])));
    }

    public function isPending(Request $request): bool
    {
        $user = $this->security->getUser();

        return $user instanceof SecurityUser && $request->hasSession() && $user->id() === $request->getSession()->get(self::PENDING);
    }

    /**
     * The second factor was given: opens the session, under a new identifier (the one used until now
     * was only worth a password).
     */
    public function clear(Request $request): void
    {
        if ($request->hasSession() && $request->getSession()->has(self::PENDING)) {
            $request->getSession()->remove(self::PENDING);
            $request->getSession()->migrate(true);
        }
    }
}

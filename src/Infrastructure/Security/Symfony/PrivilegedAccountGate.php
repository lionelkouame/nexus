<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Symfony;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Two-factor authentication is mandatory for administrative accounts (issue #121). The use cases
 * refuse every platform administration act without it; on the web pages, a platform administrator
 * who has not enrolled yet is led from the back-office to the enrolment page instead of an error.
 */
final readonly class PrivilegedAccountGate
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {}

    /**
     * Runs after the firewall (priority 8) and the two-factor sign-in gate (priority 7).
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 6)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get('_canonical_route') ?? $request->attributes->get('_route');
        if (!$event->isMainRequest() || !\is_string($route) || !str_starts_with($route, 'admin_')) {
            return;
        }
        $user = $this->security->getUser();
        if (!$user instanceof SecurityUser || $user->hasSecondFactor() || !\in_array('ROLE_PLATFORM_ADMIN', $user->getRoles(), true)) {
            return;
        }
        if ($request->hasSession() && $request->getSession() instanceof FlashBagAwareSessionInterface) {
            $request->getSession()->getFlashBag()->add('error', 'second_factor.mandatory_notice');
        }
        $event->setResponse(new RedirectResponse($this->urls->generate('my_second_factor', ['_locale' => $request->getLocale()])));
    }
}

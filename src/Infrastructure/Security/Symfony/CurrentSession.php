<?php

declare(strict_types=1);

namespace App\Infrastructure\Security\Symfony;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * The session a person changes their password or their second factor from. The use case closes every
 * session of the account; this one goes on, since the person has just proved who they are.
 */
final readonly class CurrentSession
{
    public function __construct(
        private TokenStorageInterface $tokens,
        private SecurityUserProvider $users,
        private RequestStack $requests,
    ) {}

    /**
     * Brings the session up to the new state of the account, under a new identifier.
     */
    public function goOn(): void
    {
        $token = $this->tokens->getToken();
        $user = $token?->getUser();
        if (null === $token || !$user instanceof SecurityUser) {
            return;
        }
        $token->setUser($this->users->loadUserByIdentifier($user->getUserIdentifier()));
        $request = $this->requests->getCurrentRequest();
        if (null !== $request && $request->hasSession()) {
            $request->getSession()->migrate(true);
        }
    }
}

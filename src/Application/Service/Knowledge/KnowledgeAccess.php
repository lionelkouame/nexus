<?php

declare(strict_types=1);

namespace App\Application\Service\Knowledge;

use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\KnowledgeArticle;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Knowledge\KnowledgeArticleNotFoundException;
use App\Domain\Port\Repository\KnowledgeArticleRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Knowledge\KnowledgeArticleId;

/**
 * Reading and qualification rules of knowledge articles. The author, as long as they keep the
 * rights of a member in the article's structure, and its coordinators always read it; others read it
 * once validated, according to the level at which it is actually diffused (outside its structure only
 * once that diffusion is authorised).
 * Administering the platform opens no article: only a habilitation does.
 */
final readonly class KnowledgeAccess
{
    public function __construct(
        private KnowledgeArticleRepositoryInterface $articles,
        private AccessControl $accessControl,
    ) {}

    public function canRead(?Account $reader, KnowledgeArticle $article): bool
    {
        if ($this->canEdit($reader, $article)) {
            return true;
        }
        $level = $article->effectiveLevel();
        if (null === $level) {
            return false;
        }
        if (!$level->requiresAccount()) {
            return true;
        }
        if (null === $reader) {
            return false;
        }
        if ($level->requiresNetworkMembership()) {
            return $this->accessControl->isNetworkMember($reader);
        }
        $role = $level->requiredRole();

        return null === $role || $this->accessControl->has($reader, $article->structureId(), $role);
    }

    /**
     * Coordinators of the article's structure review and validate it.
     */
    public function canCurate(Account $reader, KnowledgeArticle $article): bool
    {
        return $this->accessControl->has($reader, $article->structureId(), HabilitationRole::Coordinator);
    }

    /**
     * Administrators of the article's structure decide its use beyond the validation of its
     * content: its diffusion outside the structure, and its processing by an AI provider. The same
     * person may also have validated it, when they hold both authorisations.
     */
    public function canDecideUse(?Account $reader, KnowledgeArticle $article): bool
    {
        return null !== $reader && $this->accessControl->has($reader, $article->structureId(), HabilitationRole::Admin);
    }

    /**
     * Having written the article gives rights on it only while the author keeps those of a member in
     * its structure: a suspended or ended membership, or a withdrawn role, takes them away.
     */
    private function isActiveAuthor(Account $reader, KnowledgeArticle $article): bool
    {
        return $article->isWrittenBy($reader->id()) && $this->accessControl->has($reader, $article->structureId(), HabilitationRole::Member);
    }

    /**
     * The author and the coordinators of the structure edit (rewrite, classify) the article.
     */
    public function canEdit(?Account $reader, KnowledgeArticle $article): bool
    {
        return null !== $reader && ($this->isActiveAuthor($reader, $article) || $this->canCurate($reader, $article));
    }

    /**
     * The qualification transitions the reader may apply among those enabled by the workflow:
     * the author submits their draft, coordinators submit, request changes, validate (not their own
     * article) and archive.
     *
     * @param list<string> $enabled
     *
     * @return list<string>
     */
    public function allowedTransitions(?Account $reader, KnowledgeArticle $article, array $enabled): array
    {
        if (null === $reader) {
            return [];
        }
        $curator = $this->canCurate($reader, $article);
        $author = $article->isWrittenBy($reader->id());
        $activeAuthor = $this->isActiveAuthor($reader, $article);

        return array_values(array_filter($enabled, static fn (string $transition): bool => match ($transition) {
            'submit' => $activeAuthor || $curator,
            'validate' => $curator && !$author,
            default => $curator,
        }));
    }

    /**
     * @throws KnowledgeArticleNotFoundException
     */
    public function load(?Account $reader, string $articleId): KnowledgeArticle
    {
        try {
            $article = $this->articles->get(KnowledgeArticleId::make($articleId));
        } catch (InvalidValueException) {
            throw KnowledgeArticleNotFoundException::withId($articleId);
        }
        if (!$this->canRead($reader, $article)) {
            throw KnowledgeArticleNotFoundException::withId($articleId);
        }

        return $article;
    }

    /**
     * @param list<KnowledgeArticle> $articles
     *
     * @return list<KnowledgeArticle>
     */
    public function readable(?Account $reader, array $articles): array
    {
        return array_values(array_filter($articles, fn (KnowledgeArticle $article): bool => $this->canRead($reader, $article)));
    }
}

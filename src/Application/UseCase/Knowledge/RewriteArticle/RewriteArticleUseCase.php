<?php

declare(strict_types=1);

namespace App\Application\UseCase\Knowledge\RewriteArticle;

use App\Application\Service\Knowledge\KnowledgeAccess;
use App\Application\Service\Knowledge\KnowledgePresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Knowledge\InvalidQualificationException;
use App\Domain\Exception\Knowledge\KnowledgeArticleNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\KnowledgeArticleRepositoryInterface;
use App\Domain\ValueObject\Knowledge\DiffusionLevel;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;

/**
 * The author (or a coordinator) rewrites a draft.
 *
 * @implements UseCaseInterface<RewriteArticleRequest, RewriteArticleResponse>
 */
final readonly class RewriteArticleUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private KnowledgeAccess $knowledgeAccess,
        private KnowledgePresenter $presenter,
        private KnowledgeArticleRepositoryInterface $articles,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RewriteArticleRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws KnowledgeArticleNotFoundException
     * @throws InvalidQualificationException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): RewriteArticleResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $article = $this->knowledgeAccess->load($actor, $request->articleId);
        if (!$this->knowledgeAccess->canEdit($actor, $article)) {
            throw ActionNotAllowedException::missingRole('coordinator');
        }
        $article->rewrite(
            new Label($request->title),
            new Text($request->content),
            DiffusionLevel::tryFrom($request->level) ?? throw new InvalidValueException('Unknown diffusion level.'),
            $this->clock->now(),
        );
        $this->articles->save($article);

        return new RewriteArticleResponse($this->presenter->present($actor, $article));
    }
}

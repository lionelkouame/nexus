<?php

declare(strict_types=1);

namespace App\Application\UseCase\Media\UploadMedia;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Media;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Media\InvalidMediaException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Media\ImagePreparationInterface;
use App\Domain\Port\Media\MediaStorageInterface;
use App\Domain\Port\Repository\MediaRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Media\MediaView;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Media\MediaId;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A coordinator adds an image to the structure's media library, with its alternative text. The image
 * is stored without what its file says about the person who took it (issue #167).
 *
 * @implements UseCaseInterface<UploadMediaRequest, UploadMediaResponse>
 */
final readonly class UploadMediaUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private MediaRepositoryInterface $media,
        private MediaStorageInterface $storage,
        private ImagePreparationInterface $preparation,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param UploadMediaRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws StructureNotFoundException
     * @throws InvalidMediaException
     * @throws InvalidValueException
     */
    public function execute(UseCaseRequestInterface $request): UploadMediaResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $structure = $this->structures->get(StructureId::make($request->structureId, $this->idValidator));
        } catch (InvalidValueException) {
            throw StructureNotFoundException::withId($request->structureId);
        }
        $this->accessControl->require($actor, $structure->id(), HabilitationRole::Coordinator);

        $alt = new Label($request->alt);
        $fileName = new Label(basename($request->fileName));
        $facts = $this->storage->inspect($request->contents);
        $type = Media::accept(\strlen($request->contents), $facts);
        \assert(null !== $facts);
        $picture = $this->preparation->prepare($request->contents, $type);
        $media = Media::upload(
            MediaId::make($this->idGenerator->generate()),
            $structure->id(),
            $this->storage->store($picture, $type->extension()),
            $fileName,
            $type,
            \strlen($picture),
            $facts,
            $alt,
            $actor->id(),
            $this->clock->now(),
        );
        $this->media->save($media);

        return new UploadMediaResponse(MediaView::of($media, $this->storage->url($media->storageKey())));
    }
}

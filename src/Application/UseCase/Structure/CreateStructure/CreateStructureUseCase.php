<?php

declare(strict_types=1);

namespace App\Application\UseCase\Structure\CreateStructure;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\Structure;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\InvalidStructureHierarchyException;
use App\Domain\Exception\Structure\StructureAlreadyExistsException;
use App\Domain\Exception\Structure\StructureNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ReadModel\Structure\StructureDetails;
use App\Domain\ValueObject\Shared\CountryCode;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageList;
use App\Domain\ValueObject\Structure\StructureCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Structure\StructureType;

/**
 * A platform administrator registers ADESS International (only one) or a national association
 * attached to it. The control is made here, whatever the channel (API, page, command).
 *
 * @implements UseCaseInterface<CreateStructureRequest, CreateStructureResponse>
 */
final readonly class CreateStructureUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private StructureRepositoryInterface $structures,
        private IdGeneratorInterface $idGenerator,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param CreateStructureRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws InvalidValueException
     * @throws InvalidStructureHierarchyException
     * @throws StructureAlreadyExistsException
     * @throws StructureNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): CreateStructureResponse
    {
        $this->accessControl->platformAdmin($request->actorId);
        $type = StructureType::tryFrom($request->type) ?? throw new InvalidValueException('The structure type must be "international" or "national".');
        $id = StructureId::make($this->idGenerator->generate());
        $code = new StructureCode($request->code);
        $name = new Label($request->name);
        $languages = new LanguageList($request->languages);
        $now = $this->clock->now();

        if (StructureType::International === $type) {
            if (null !== $request->parentId || null !== $request->country) {
                throw InvalidStructureHierarchyException::internationalHasNoParent();
            }
            if (null !== $this->structures->findInternational()) {
                throw StructureAlreadyExistsException::international();
            }
            $structure = Structure::international($id, $code, $name, $languages, $now);
        } else {
            if (null === $request->parentId) {
                throw InvalidStructureHierarchyException::nationalNeedsInternationalParent();
            }
            if (null === $request->country) {
                throw InvalidStructureHierarchyException::nationalNeedsCountry();
            }
            $parent = $this->structures->get(StructureId::make($request->parentId, $this->idValidator));
            $structure = Structure::national($id, $code, $name, new CountryCode($request->country), $parent, $languages, $now);
        }

        $this->structures->save($structure);

        return new CreateStructureResponse(StructureDetails::fromStructure($structure));
    }
}

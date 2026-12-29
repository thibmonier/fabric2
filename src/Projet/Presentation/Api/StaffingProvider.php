<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\Staffing\ConsulterStaffingHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<StaffingApi> */
final readonly class StaffingProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private ConsulterStaffingHandler $staffing) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): StaffingApi
    {
        $id = $uriVariables['id'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoir($projet);

        try {
            return StaffingApi::depuis($projet->id, ($this->staffing)($projet->id, $this->semaines($context['request'] ?? null)));
        } catch (\InvalidArgumentException $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    private function semaines(mixed $requete): int
    {
        $valeur = $requete instanceof Request ? $requete->query->get('semaines') : null;
        if (null === $valeur) {
            return ConsulterStaffingHandler::SEMAINES;
        }

        return \is_string($valeur) && 1 === preg_match('/^\d{1,3}$/', $valeur) ? (int) $valeur : throw new UnprocessableEntityHttpException('Le paramètre « semaines » est un entier de 1 à 12.');
    }
}

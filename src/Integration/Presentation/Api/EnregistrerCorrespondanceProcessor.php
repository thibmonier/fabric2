<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Integration\Application\EnregistrerCorrespondance;
use App\Integration\Application\EnregistrerCorrespondanceHandler;
use App\Integration\Application\ListerCorrespondancesHandler;
use App\Integration\Domain\CorrespondanceInvalide;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Presentation\AuteurConnecte;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, CorrespondanceApi> */
final readonly class EnregistrerCorrespondanceProcessor implements ProcessorInterface
{
    private const array CHAMPS = ['source', 'type', 'cleSource', 'idInterne'];

    public function __construct(
        private DroitImporter $droit,
        private AuteurConnecte $auteur,
        private EnregistrerCorrespondanceHandler $enregistrer,
        private ListerCorrespondancesHandler $lister,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CorrespondanceApi
    {
        $this->droit->exiger();
        $corps = $this->corps($context['request'] ?? null);

        try {
            ($this->enregistrer)(new EnregistrerCorrespondance($corps['source'], $corps['type'], $corps['cleSource'], $corps['idInterne'], $this->auteur->code()));
        } catch (SourceInconnue|CorrespondanceInvalide $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }

        foreach (($this->lister)() as $vue) {
            if ($vue->source === $corps['source'] && $vue->type === $corps['type'] && $vue->cleSource === trim($corps['cleSource'])) {
                return CorrespondanceApi::depuis($vue);
            }
        }

        throw new \LogicException('La correspondance enregistrée est introuvable.');
    }

    /** @return array{source: string, type: string, cleSource: string, idInterne: string} */
    private function corps(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }

        try {
            $donnees = $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }

        $corps = [];
        foreach (self::CHAMPS as $champ) {
            $valeur = $donnees[$champ] ?? null;
            if (!\is_string($valeur)) {
                throw new UnprocessableEntityHttpException(\sprintf('Le champ « %s » est obligatoire (texte).', $champ));
            }
            $corps[$champ] = $valeur;
        }

        /** @var array{source: string, type: string, cleSource: string, idInterne: string} $corps */
        return $corps;
    }
}

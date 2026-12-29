<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\AjouterNote\AjouterNote;
use App\Projet\Application\AjouterNote\AjouterNoteHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, NoteApi> */
final readonly class AjouterNoteProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private AuteurConnecte $auteur, private VoirProjetHandler $voir, private AjouterNoteHandler $ajouter) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): NoteApi
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerNoter(($this->voir)($projetId));
            $corps = $this->corps($context['request'] ?? null);

            return NoteApi::depuis(($this->ajouter)(new AjouterNote($projetId, $corps['type'], $corps['contenu'], $this->auteur->code(), $corps['responsable'], $corps['echeance'])));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    /** @return array{type: string, contenu: string, responsable: ?string, echeance: ?string} */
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

        return [
            'type' => self::texte($donnees, 'type') ?? '',
            'contenu' => self::texte($donnees, 'contenu') ?? '',
            'responsable' => self::texte($donnees, 'responsable'),
            'echeance' => self::texte($donnees, 'echeance'),
        ];
    }

    /** @param array<mixed> $donnees */
    private static function texte(array $donnees, string $champ): ?string
    {
        $valeur = $donnees[$champ] ?? null;
        if (null !== $valeur && !\is_string($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $champ));
        }

        return $valeur;
    }
}

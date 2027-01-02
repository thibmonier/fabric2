<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\ResteAFaire\ProjetDuLotHandler;
use App\Projet\Application\ResteAFaire\SaisirResteAFaire;
use App\Projet\Application\ResteAFaire\SaisirResteAFaireHandler;
use App\Projet\Domain\LotInconnu;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, ResteAFaireApi> */
final readonly class SaisirResteAFaireProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private ProjetDuLotHandler $projetDuLot,
        private SaisirResteAFaireHandler $saisir,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ResteAFaireApi
    {
        $lotId = \is_string($uriVariables['lotId'] ?? null) ? $uriVariables['lotId'] : '';
        try {
            $this->droit->exigerSaisirResteAFaire(($this->projetDuLot)($lotId));
            $corps = $this->corps($context['request'] ?? null);

            return ResteAFaireApi::depuis(($this->saisir)(new SaisirResteAFaire($lotId, $corps['jours'], $corps['commentaire'], $this->auteur->code(), $corps['profil'])));
        } catch (LotInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ResteAFaireInvalide $erreur) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : %s', $erreur->champ, $erreur->getMessage()), $erreur);
        }
    }

    /** @return array{jours: string, commentaire: ?string, profil: ?string} */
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
        $jours = $donnees['jours'] ?? null;
        $commentaire = $donnees['commentaire'] ?? null;
        if (!\is_string($jours) && !\is_int($jours) && !\is_float($jours)) {
            throw new UnprocessableEntityHttpException('Champ « jours » : obligatoire (nombre de jours).');
        }
        if (null !== $commentaire && !\is_string($commentaire)) {
            throw new UnprocessableEntityHttpException('Champ « commentaire » : texte attendu.');
        }

        $profil = $donnees['profil'] ?? null;
        if (null !== $profil && !\is_string($profil)) {
            throw new UnprocessableEntityHttpException('Champ « profil » : code de profil attendu.');
        }

        return ['jours' => (string) $jours, 'commentaire' => $commentaire, 'profil' => $profil];
    }
}

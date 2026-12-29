<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\EnregistrerPointHebdo;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\PointHebdoRepository;
use App\Shared\Domain\Horloge;

/**
 * Cas d'usage unique de l'écran et de l'API. Le droit PROJET_SAISIR_POINT_HEBDO est exigé par l'appelant.
 * Les chiffres sont relus ici, jamais reçus du client : le point fige ce que la fiche projet affiche à cet instant.
 */
final readonly class EnregistrerPointHebdoHandler
{
    public const int SYNTHESE_MAX = 2000;

    public function __construct(private PointHebdoRepository $points, private ChiffresProjet $chiffres, private Horloge $horloge) {}

    /**
     * @throws PointHebdoInvalide
     * @throws PointHebdoDejaEnregistre
     */
    public function __invoke(EnregistrerPointHebdo $commande): PointHebdo
    {
        $synthese = $this->synthese($commande->synthese);
        $maintenant = $this->horloge->maintenant();
        $semaine = PointHebdo::lundiDe($maintenant);
        $existant = $this->points->deLaSemaine($commande->projetId, $semaine);
        null === $existant || throw new PointHebdoDejaEnregistre($existant);

        $chiffres = $this->chiffres->duProjet($commande->projetId);
        $point = new PointHebdo($this->points->identifiantSuivant(), $commande->projetId, $semaine, $synthese, $chiffres->consomme, $chiffres->resteAFaire, $chiffres->atterrissage, $commande->auteur, $maintenant);
        $this->points->ajouter($point);

        return $point;
    }

    /** @throws PointHebdoInvalide */
    private function synthese(?string $texte): ?string
    {
        $texte = trim($texte ?? '');
        if (mb_strlen($texte) > self::SYNTHESE_MAX) {
            throw PointHebdoInvalide::syntheseTropLongue(self::SYNTHESE_MAX);
        }

        return '' === $texte ? null : $texte;
    }
}

<?php

declare(strict_types=1);

// Story: US-011, US-012

namespace App\Projet\Application\EnregistrerPointHebdo;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\SeuilCritique;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutGlobal;
use App\Shared\Domain\Horloge;

/**
 * Cas d'usage unique de l'écran et de l'API. Le droit PROJET_SAISIR_POINT_HEBDO est exigé par l'appelant.
 * Les chiffres sont relus ici, jamais reçus du client : le point fige ce que la fiche projet affiche à cet instant.
 * Le statut global suit la règle du Domain (StatutGlobal) : plus favorable que le pire axe, il demande une justification ; le seuil critique impose le rouge affiché.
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
        $saisi = Statut::depuis($commande->statutGlobal, 'statutGlobal');
        $cotations = Cotations::depuis(array_map(static fn(CotationSaisie $c): Cotation => Cotation::depuis($c->axe, $c->niveau, $c->tendance), $commande->cotations));
        $maintenant = $this->horloge->maintenant();
        $semaine = PointHebdo::lundiDe($maintenant);
        $existant = $this->points->deLaSemaine($commande->projetId, $semaine);
        null === $existant || throw new PointHebdoDejaEnregistre($existant);

        $chiffres = $this->chiffres->duProjet($commande->projetId);
        $statut = StatutGlobal::evaluer($saisi, $commande->justification, $cotations, SeuilCritique::franchi($chiffres->consomme, $chiffres->budgetRevise));
        $point = new PointHebdo($this->points->identifiantSuivant(), $commande->projetId, $semaine, $synthese, $statut, $cotations, $chiffres->consomme, $chiffres->resteAFaire, $chiffres->atterrissage, $commande->auteur, $maintenant);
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

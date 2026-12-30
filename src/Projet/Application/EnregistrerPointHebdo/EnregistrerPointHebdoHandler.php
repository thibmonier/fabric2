<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013

namespace App\Projet\Application\EnregistrerPointHebdo;

use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Jalon;
use App\Projet\Domain\JalonRepository;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\PointHebdoRepository;
use App\Projet\Domain\Statut;
use App\Projet\Domain\StatutCalcule;
use App\Projet\Domain\StatutCalculeProjets;
use App\Projet\Domain\StatutGlobal;
use App\Projet\Domain\SuiviJalon;
use App\Shared\Application\ProjetsModifies;
use App\Shared\Domain\Horloge;

/**
 * Cas d'usage unique de l'écran et de l'API. Le droit PROJET_SAISIR_POINT_HEBDO est exigé par l'appelant.
 * Les chiffres sont relus ici, jamais reçus du client : le point fige ce que la fiche projet affiche à cet instant.
 * Le statut global suit la règle du Domain (StatutGlobal) : plus favorable que le pire axe, il demande une justification ; un rouge calculé (US-016) impose le rouge affiché, quoi que le chef de projet saisisse.
 */
final readonly class EnregistrerPointHebdoHandler
{
    public const int SYNTHESE_MAX = 2000;

    public function __construct(private PointHebdoRepository $points, private ChiffresProjet $chiffres, private Horloge $horloge, private JalonRepository $jalons, private StatutCalculeProjets $statuts, private ProjetsModifies $projets) {}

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
        $statut = StatutGlobal::evaluer($saisi, $commande->justification, $cotations, StatutCalcule::Rouge === $this->statuts->duProjet($commande->projetId));
        $jalon = $this->jalons->prochain($commande->projetId, $semaine);
        $dateJalon = $this->dateJalon($commande->dateJalon, $jalon);
        $suivi = $this->suivi($commande->confianceJalon, $jalon, $dateJalon, $this->points->precedent($commande->projetId, $semaine)?->jalon);
        $point = new PointHebdo($this->points->identifiantSuivant(), $commande->projetId, $semaine, $synthese, $statut, $cotations, $suivi, $chiffres->consomme, $chiffres->resteAFaire, $chiffres->atterrissage, $commande->auteur, $maintenant);
        $this->points->ajouter($point);
        $this->projets->projet($commande->projetId);
        // shortcut : le décalage suit l'enregistrement sans transaction commune, un échec entre les deux laisserait le jalon à son ancienne date ; à regrouper quand un port de transaction existera dans Projet.
        null !== $jalon && null !== $dateJalon && $dateJalon != $jalon->datePrevue && $this->jalons->deplacer($jalon, $dateJalon);

        return $point;
    }

    /** @throws PointHebdoInvalide confiance absente, hors bornes, ou saisie sans jalon à venir */
    private function suivi(?int $confiance, ?Jalon $jalon, ?\DateTimeImmutable $date, ?SuiviJalon $precedent): ?SuiviJalon
    {
        if (null === $jalon || null === $date) {
            null === $confiance || throw new PointHebdoInvalide('confianceJalon', 'La confiance ne se saisit pas : aucun jalon à venir.');

            return null;
        }

        return SuiviJalon::constater($jalon, $date, $precedent, $confiance ?? throw new PointHebdoInvalide('confianceJalon', 'La confiance dans le prochain jalon est obligatoire (de 1 à 5).'));
    }

    /** @throws PointHebdoInvalide date illisible */
    private function dateJalon(?string $texte, ?Jalon $jalon): ?\DateTimeImmutable
    {
        if (null === $texte || null === $jalon) {
            return $jalon?->datePrevue;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $texte);

        return false !== $date && $date->format('Y-m-d') === $texte ? $date : throw new PointHebdoInvalide('dateJalon', \sprintf('« %s » n\'est pas une date (AAAA-MM-JJ).', $texte));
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

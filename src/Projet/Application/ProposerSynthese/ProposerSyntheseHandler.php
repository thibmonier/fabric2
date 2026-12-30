<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Application\ProposerSynthese;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Domain\Cotation;
use App\Projet\Domain\Cotations;
use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PersonnesConnues;
use App\Projet\Domain\Ia\PlafondAppelsIa;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\Statut;
use App\Shared\Domain\Horloge;

/**
 * Cas d'usage unique de l'écran et de l'API. Le droit PROJET_SAISIR_POINT_HEBDO est exigé par l'appelant.
 * Ordre : fonction active, point valide, plafond du jour, puis appel ; le journal ne garde que le profil, l'heure, la taille et le résultat.
 */
final readonly class ProposerSyntheseHandler
{
    public function __construct(private ConfigurationIa $configuration, private JournalAppelsIa $journal, private AssistantRedaction $assistant, private PersonnesConnues $personnes, private Horloge $horloge) {}

    /**
     * @throws IaDesactivee
     * @throws PointHebdoInvalide
     * @throws PlafondIaAtteint
     * @throws FournisseurIndisponible
     */
    public function __invoke(ProposerSynthese $commande): PropositionSynthese
    {
        $this->configuration->active() || throw new IaDesactivee('La synthèse automatique est désactivée.');
        $consigne = $this->consigne($commande);
        $debut = $this->horloge->maintenant();
        PlafondAppelsIa::exigerSousLePlafond($this->journal->appelsDepuis($commande->profil, self::minuitDeParis($debut)));

        try {
            $texte = $this->assistant->proposer($consigne);
            $this->journaliser($commande->profil, $debut, $consigne, 'ok');

            return new PropositionSynthese($texte);
        } catch (FournisseurIndisponible $erreur) {
            $this->journaliser($commande->profil, $debut, $consigne, 'echec');
            throw $erreur;
        }
    }

    /** @throws PointHebdoInvalide */
    private function consigne(ProposerSynthese $commande): ConsigneSynthese
    {
        $cotations = Cotations::depuis(array_map(static fn(CotationSaisie $c): Cotation => Cotation::depuis($c->axe, $c->niveau, $c->tendance), $commande->cotations));

        return ConsigneSynthese::depuis($cotations, Statut::depuis($commande->statutGlobal, 'statutGlobal'), $commande->justification, $commande->notes, new Pseudonymiseur($this->personnes->noms()));
    }

    private function journaliser(string $profil, \DateTimeImmutable $debut, ConsigneSynthese $consigne, string $resultat): void
    {
        $this->journal->enregistrer($profil, $debut, $consigne->taille(), self::millisecondesDepuis($debut, $this->horloge->maintenant()), $resultat);
    }

    private static function millisecondesDepuis(\DateTimeImmutable $debut, \DateTimeImmutable $fin): int
    {
        return max(0, (int) round(((float) $fin->format('U.u') - (float) $debut->format('U.u')) * 1000));
    }

    private static function minuitDeParis(\DateTimeImmutable $instant): \DateTimeImmutable
    {
        return new \DateTimeImmutable($instant->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'), new \DateTimeZone('Europe/Paris'));
    }
}

<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Application\PreparerPoint;

use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PlafondAppelsIa;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\Ia\PreparationPoint;
use App\Projet\Domain\Ia\Pseudonymiseur;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ProjetLecture;
use App\Projet\Domain\RisqueRepository;
use App\Shared\Application\NomsCollaborateurs;
use App\Shared\Domain\Horloge;
use Psr\Log\LoggerInterface;

/**
 * Cas d'usage unique de l'écran et de l'API ; le droit sur le projet est exigé par l'appelant. Rien n'est enregistré ni publié :
 * la préparation est une proposition que le directeur valide. Ordre : fonction active, projet, sources (notes des 4 dernières semaines,
 * risques ouverts), puis, s'il y en a, réservation atomique sous le plafond partagé avec la synthèse, appel, validation des sources.
 * Le journal d'appels et le journal des rejets ne contiennent aucun contenu de note.
 */
final readonly class PreparerPointCpDpHandler
{
    public const string FENETRE = '-28 days';

    public function __construct(
        private ConfigurationIa $configuration,
        private JournalAppelsIa $journal,
        private AssistantPreparation $assistant,
        private NomsCollaborateurs $personnes,
        private ProjetLecture $projets,
        private NoteRepository $notes,
        private RisqueRepository $risques,
        private Horloge $horloge,
        private LoggerInterface $rejets,
    ) {}

    /**
     * @throws IaDesactivee
     * @throws ProjetInconnu
     * @throws PlafondIaAtteint
     * @throws FournisseurIndisponible
     */
    public function __invoke(PreparerPointCpDp $commande): PreparationPoint
    {
        $this->configuration->active() || throw new IaDesactivee('La préparation du point par l\'IA est désactivée.');
        $consigne = $this->consigne($commande->projetId);
        if ($consigne->estVide()) {
            return PreparationPoint::vide($this->assistant->simulation());
        }
        $debut = $this->horloge->maintenant();
        $reservation = $this->journal->reserver($commande->profil, $debut, PlafondAppelsIa::debutDeJournee($debut), PlafondAppelsIa::PAR_JOUR, $consigne->taille()) ?? throw PlafondAppelsIa::atteint();

        try {
            $preparation = PreparationPoint::depuisReponse($this->assistant->preparer($consigne), $consigne, $this->assistant->simulation());
        } catch (\Throwable $erreur) {
            $this->terminer($reservation, $debut, 'echec');
            throw $erreur;
        }
        $this->terminer($reservation, $debut, 'ok');
        $preparation->ecartes > 0 && $this->rejets->warning('Préparation du point : éléments écartés faute de source valide.', ['projet' => $commande->projetId, 'ecartes' => $preparation->ecartes]);

        return $preparation;
    }

    /** Le nom du projet et celui du client sont pseudonymisés comme les personnes : ils peuvent figurer dans le texte d'une note. */
    private function consigne(string $projetId): ConsignePreparationPoint
    {
        $projet = $this->projets->trouver($projetId) ?? throw ProjetInconnu::pourId($projetId);
        $maintenant = $this->horloge->maintenant();
        $depuis = $maintenant->modify(self::FENETRE);
        $notes = array_values(array_filter($this->notes->fil($projetId, null, null), static fn($note): bool => $note->creeLe >= $depuis));
        $noms = [...$this->personnes->noms(), $projet->nom => 'PROJET', $projet->client => 'CLIENT'];

        return ConsignePreparationPoint::depuis($notes, $this->risques->ouvertsDuProjet($projetId), $maintenant, new Pseudonymiseur($noms));
    }

    private function terminer(string $reservation, \DateTimeImmutable $debut, string $resultat): void
    {
        $fin = $this->horloge->maintenant();
        $this->journal->terminer($reservation, max(0, (int) round(((float) $fin->format('U.u') - (float) $debut->format('U.u')) * 1000)), $resultat);
    }
}

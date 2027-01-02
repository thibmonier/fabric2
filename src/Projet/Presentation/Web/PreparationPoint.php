<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Presentation\Web;

use App\Projet\Application\AjouterNote\AjouterNote;
use App\Projet\Application\AjouterNote\AjouterNoteHandler;
use App\Projet\Application\FilNotes\FilNotes;
use App\Projet\Application\FilNotes\FilNotesHandler;
use App\Projet\Application\PreparerPoint\OrdreDuJour;
use App\Projet\Application\PreparerPoint\PreparerPointCpDp;
use App\Projet\Application\PreparerPoint\PreparerPointCpDpHandler;
use App\Projet\Application\Risques\ListerRisquesHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\ElementPreparation;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PlafondAppelsIa;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\Ia\PreparationPoint as Preparation;
use App\Projet\Domain\Ia\TypeSourcePreparation;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Application\NomsAffichage;
use App\Shared\Domain\Horloge;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Préparation du point CP / DP par l'IA : même handler, même droit (PROJET_PREPARER_POINT) et même plafond que l'API.
 * Le projet est une propriété non écrivable ; chaque rendu et chaque action revérifient le droit (404 sinon). La proposition
 * n'est jamais enregistrée : le directeur retient, corrige puis valide. Décision du PO (02/01/2027) : la sélection validée
 * est publiée comme une note du fil du projet (mêmes handler et droit PROJET_NOTER que le fil) ; un texte trop long pour
 * une note est refusé, jamais tronqué ; valider deux fois le même résultat réutilise la note déjà publiée.
 *
 * @phpstan-type ElementVue array{type: string, texte: string, sourceType: string, sourceId: string, sourceDate: string, sourceAuteur: string, sourceLibelle: string}
 */
#[AsLiveComponent('PreparationPoint', template: 'components/PreparationPoint.html.twig')]
final class PreparationPoint
{
    use DefaultActionTrait;

    public const string INITIAL = 'initial';
    public const string PROPOSITION = 'proposition';
    public const string VIDE = 'vide';
    public const string ERREUR = 'erreur';
    public const string VALIDEE = 'validee';

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp]
    public string $etat = self::INITIAL;

    /** @var list<ElementVue> */
    #[LiveProp]
    public array $elements = [];

    #[LiveProp]
    public int $ecartes = 0;

    #[LiveProp]
    public bool $simulation = true;

    /** @var array<int|string, mixed> case cochée par rang d'élément ; tout est retenu tant que le directeur n'a rien écarté */
    #[LiveProp(writable: true)]
    public array $retenus = [];

    /** @var array<int|string, mixed> texte corrigé par rang d'élément */
    #[LiveProp(writable: true)]
    public array $textes = [];

    /** @var list<ElementVue> */
    #[LiveProp]
    public array $validees = [];

    #[LiveProp]
    public bool $selectionVide = false;

    /** Longueur de l'ordre du jour quand elle dépasse la limite d'une note, 0 sinon. */
    #[LiveProp]
    public int $ordreTropLong = 0;

    #[LiveProp]
    public string $noteId = '';

    private ?ProjetConsomme $projet = null;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly PreparerPointCpDpHandler $preparer,
        private readonly FilNotesHandler $notes,
        private readonly AjouterNoteHandler $ajouter,
        private readonly NomsAffichage $noms,
        private readonly ListerRisquesHandler $risques,
        private readonly ConfigurationIa $configuration,
        private readonly JournalAppelsIa $journal,
        private readonly Horloge $horloge,
    ) {}

    public function mount(string $projetId): void
    {
        $this->projetId = $projetId;
    }

    #[LiveAction]
    public function preparer(): void
    {
        $this->projet();
        $this->selectionVide = false;
        $this->ordreTropLong = 0;
        $this->noteId = '';
        $this->validees = [];
        if (!$this->disponible()) {
            return;
        }
        try {
            $preparation = ($this->preparer)(new PreparerPointCpDp($this->auteur->code(), $this->projetId));
        } catch (IaDesactivee|PlafondIaAtteint) {
            // Coupée ou plafonnée depuis l'affichage : le rendu suivant remplace le bouton par l'explication.
            return;
        } catch (FournisseurIndisponible) {
            $this->etat = self::ERREUR;

            return;
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->recevoir($preparation);
    }

    #[LiveAction]
    public function valider(): void
    {
        $this->projet();
        $retenus = [];
        foreach ($this->elements as $rang => $element) {
            if (!$this->estRetenu((string) $rang)) {
                continue;
            }
            $texte = $this->textes[$rang] ?? null;
            $texte = \is_string($texte) ? trim(mb_substr($texte, 0, Preparation::TEXTE_MAX)) : '';
            $retenus[] = ['texte' => '' === $texte ? $element['texte'] : $texte] + $element;
        }
        $this->selectionVide = [] === $retenus;
        $this->ordreTropLong = 0;
        if ($this->selectionVide) {
            return;
        }
        $texte = OrdreDuJour::texte(array_map($this->avecNomDeLAuteur(...), $retenus));
        if (mb_strlen($texte) > AjouterNoteHandler::CONTENU_MAX) {
            $this->ordreTropLong = mb_strlen($texte);

            return;
        }
        $this->noteId = $this->publier($texte);
        $this->validees = $retenus;
        $this->etat = self::VALIDEE;
    }

    #[LiveAction]
    public function toutEcarter(): void
    {
        $this->projet();
        $this->reinitialiser();
    }

    public function projet(): ProjetConsomme
    {
        if (null === $this->projet) {
            try {
                $this->projet = ($this->voir)($this->projetId);
            } catch (ProjetInconnu $erreur) {
                throw new NotFoundHttpException($erreur->getMessage(), $erreur);
            }
            $this->droit->exigerPreparerPoint($this->projet);
        }

        return $this->projet;
    }

    public function fonctionActive(): bool
    {
        return $this->configuration->active();
    }

    public function preparationsDuJour(): int
    {
        return $this->journal->appelsDepuis($this->auteur->code(), PlafondAppelsIa::debutDeJournee($this->horloge->maintenant()));
    }

    public function plafondParJour(): int
    {
        return PlafondAppelsIa::PAR_JOUR;
    }

    public function plafondAtteint(): bool
    {
        return $this->preparationsDuJour() >= $this->plafondParJour();
    }

    public function disponible(): bool
    {
        return $this->fonctionActive() && !$this->plafondAtteint();
    }

    /** @return list<int> rangs des éléments cochés (tout l'est tant que rien n'a été décoché) */
    public function rangsRetenus(): array
    {
        return array_values(array_filter(array_keys($this->elements), fn(int $rang): bool => $this->estRetenu((string) $rang)));
    }

    /** Lundi et vendredi de la semaine en cours : la semaine du point, comme sur la maquette. */
    public function lundi(): \DateTimeImmutable
    {
        return $this->horloge->aujourdhui()->modify('monday this week');
    }

    public function vendredi(): \DateTimeImmutable
    {
        return $this->lundi()->modify('+4 days');
    }

    /** Publie la note, sauf si le même ordre du jour du même auteur est déjà dans le fil (double validation). */
    private function publier(string $texte): string
    {
        $auteur = $this->auteur->code();
        $this->droit->exigerNoter($this->projet());
        foreach (($this->notes)(new FilNotes($this->projetId))->notes as $vue) {
            if ($vue->note->contenu === $texte && $vue->note->auteur === $auteur) {
                return $vue->note->id;
            }
        }

        return ($this->ajouter)(new AjouterNote($this->projetId, 'note', $texte, $auteur))->id;
    }

    /**
     * @param ElementVue $element
     *
     * @return ElementVue
     */
    private function avecNomDeLAuteur(array $element): array
    {
        return '' === $element['sourceAuteur'] ? $element : ['sourceAuteur' => $this->noms->nom($element['sourceAuteur'])] + $element;
    }

    private function estRetenu(string $rang): bool
    {
        $valeur = $this->retenus[$rang] ?? true;

        return true === $valeur || '1' === $valeur || 1 === $valeur;
    }

    private function recevoir(Preparation $preparation): void
    {
        $this->simulation = $preparation->simulation;
        $this->ecartes = $preparation->ecartes;
        $this->elements = $this->vues($preparation->elements);
        $this->retenus = array_map(static fn(): bool => true, $this->elements);
        $this->textes = array_map(static fn(array $vue): string => $vue['texte'], $this->elements);
        $this->etat = [] === $this->elements && 0 === $preparation->ecartes ? self::VIDE : self::PROPOSITION;
    }

    private function reinitialiser(): void
    {
        $this->etat = self::INITIAL;
        $this->elements = [];
        $this->validees = [];
        $this->retenus = [];
        $this->textes = [];
        $this->ecartes = 0;
        $this->selectionVide = false;
        $this->ordreTropLong = 0;
        $this->noteId = '';
    }

    /**
     * Le libellé de chaque source est relu dans le projet (notes et risques ouverts) : l'élément ne porte que son identifiant.
     *
     * @param list<ElementPreparation> $elements
     *
     * @return list<ElementVue>
     */
    private function vues(array $elements): array
    {
        $notes = [];
        foreach (($this->notes)(new FilNotes($this->projetId))->notes as $vue) {
            $notes[$vue->note->id] = [$vue->note->creeLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m'), $vue->note->auteur];
        }
        $risques = [];
        foreach (($this->risques)($this->projetId)->risques as $suivi) {
            $risques[$suivi->risque->id] = $suivi->risque->libelle;
        }

        return array_map(static fn(ElementPreparation $e): array => [
            'type' => $e->type->value,
            'texte' => $e->texte,
            'sourceType' => $e->source->type->value,
            'sourceId' => $e->source->id,
            'sourceDate' => TypeSourcePreparation::Note === $e->source->type ? ($notes[$e->source->id][0] ?? '') : '',
            'sourceAuteur' => TypeSourcePreparation::Note === $e->source->type ? ($notes[$e->source->id][1] ?? '') : '',
            'sourceLibelle' => TypeSourcePreparation::Risque === $e->source->type ? ($risques[$e->source->id] ?? '') : '',
        ], $elements);
    }
}

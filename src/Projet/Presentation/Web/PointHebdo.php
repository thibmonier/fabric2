<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013, US-025

namespace App\Projet\Presentation\Web;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdo;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Application\PointHebdoNouveau\PointHebdoPreRempli;
use App\Projet\Application\ProposerSynthese\ProposerSynthese;
use App\Projet\Application\ProposerSynthese\ProposerSyntheseHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Axe;
use App\Projet\Domain\Ia\ConfigurationIa;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\JournalAppelsIa;
use App\Projet\Domain\Ia\PlafondAppelsIa;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\PointHebdo as PointEnregistre;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\Statut;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Domain\Horloge;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Point hebdomadaire du chef de projet : mêmes handlers et mêmes droits (PROJET_SAISIR_POINT_HEBDO) que l'API.
 * Le projet est une propriété non écrivable ; chaque rendu et chaque action revérifient le droit. Les chiffres ne sont jamais
 * envoyés par le navigateur : le handler les relit. Une erreur du Domain est affichée sur le champ qu'elle désigne.
 */
#[AsLiveComponent('PointHebdo', template: 'components/PointHebdo.html.twig')]
final class PointHebdo
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    /** @var array<string, string> niveau saisi par axe (vert, orange, rouge) */
    #[LiveProp(writable: true)]
    public array $niveaux = [];

    /** @var array<string, string> tendance saisie par axe (hausse, stable, baisse) */
    #[LiveProp(writable: true)]
    public array $tendances = [];

    #[LiveProp(writable: true)]
    public string $statutGlobal = 'vert';

    #[LiveProp(writable: true)]
    public string $justification = '';

    #[LiveProp(writable: true)]
    public string $synthese = '';

    #[LiveProp(writable: true)]
    public string $confiance = '';

    #[LiveProp(writable: true)]
    public string $dateJalon = '';

    /** Proposition de synthèse à relire : elle ne remplace la synthèse du point qu'à « Utiliser cette proposition ». */
    #[LiveProp(writable: true)]
    public string $proposition = '';

    #[LiveProp]
    public bool $propositionAffichee = false;

    /** `plafond` ou `indisponible` après la dernière demande de synthèse. */
    public ?string $etatSynthese = null;

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public ?PointEnregistre $publie = null;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly PointHebdoNouveauHandler $nouveau,
        private readonly EnregistrerPointHebdoHandler $enregistrer,
        private readonly ProposerSyntheseHandler $proposer,
        private readonly ConfigurationIa $configurationIa,
        private readonly JournalAppelsIa $journalIa,
        private readonly Horloge $horloge,
    ) {}

    /** Les valeurs de la semaine précédente préremplissent le formulaire ; au premier point, tout est « sous contrôle ». */
    public function mount(string $projetId): void
    {
        $this->projetId = $projetId;
        $nouveau = $this->preRempli();
        foreach (Axe::cases() as $axe) {
            $cotation = $nouveau->cotations?->de($axe);
            $this->niveaux[$axe->value] = $cotation?->niveau->value ?? Statut::Vert->value;
            $this->tendances[$axe->value] = $cotation?->tendance->value ?? 'stable';
        }
        $this->statutGlobal = ($nouveau->statutGlobal ?? Statut::Vert)->value;
        $this->synthese = $nouveau->synthese ?? '';
        $this->confiance = null === $nouveau->confiance ? '' : (string) $nouveau->confiance;
        $this->dateJalon = $nouveau->jalon?->datePrevue->format('Y-m-d') ?? '';
    }

    #[LiveAction]
    public function publier(): void
    {
        $this->droit->exigerSaisirPointHebdo($this->projet());
        $this->erreurs = [];
        try {
            $this->publie = ($this->enregistrer)(new EnregistrerPointHebdo(
                $this->projetId,
                $this->synthese,
                $this->auteur->code(),
                $this->statutGlobal,
                $this->justification,
                $this->cotationsSaisies(),
                $this->entierOuNull($this->confiance),
                '' === $this->dateJalon ? null : $this->dateJalon,
            ));
        } catch (PointHebdoInvalide $erreur) {
            $this->erreurs[$this->champDe($erreur->champ)] = $erreur->getMessage();
        } catch (PointHebdoDejaEnregistre $erreur) {
            $this->erreurs['existant'] = $erreur->getMessage();
        }
    }

    #[LiveAction]
    public function proposerSynthese(): void
    {
        $this->droit->exigerSaisirPointHebdo($this->projet());
        $this->erreurs = [];
        $this->etatSynthese = null;
        try {
            $this->proposition = ($this->proposer)(new ProposerSynthese($this->auteur->code(), $this->statutGlobal, $this->justification, $this->cotationsSaisies(), $this->synthese))->texte;
            $this->propositionAffichee = true;
        } catch (PlafondIaAtteint) {
            $this->etatSynthese = 'plafond';
        } catch (FournisseurIndisponible) {
            $this->etatSynthese = 'indisponible';
        } catch (IaDesactivee) {
            // La fonction a été coupée depuis l'affichage : le rendu suivant n'a plus de bouton.
        } catch (PointHebdoInvalide $erreur) {
            $this->erreurs[$this->champDe($erreur->champ)] = $erreur->getMessage();
        }
    }

    #[LiveAction]
    public function utiliserProposition(): void
    {
        $this->droit->exigerSaisirPointHebdo($this->projet());
        $this->synthese = $this->proposition;
        $this->ignorerProposition();
    }

    #[LiveAction]
    public function ignorerProposition(): void
    {
        $this->proposition = '';
        $this->propositionAffichee = false;
    }

    public function syntheseActive(): bool
    {
        return $this->configurationIa->active();
    }

    public function propositionsDuJour(): int
    {
        return $this->journalIa->appelsDepuis($this->auteur->code(), PlafondAppelsIa::debutDeJournee($this->horloge->maintenant()));
    }

    public function plafondParJour(): int
    {
        return PlafondAppelsIa::PAR_JOUR;
    }

    public function plafondAtteint(): bool
    {
        return 'plafond' === $this->etatSynthese || $this->propositionsDuJour() >= $this->plafondParJour();
    }

    /** Le reste à faire d'un lot vient d'être enregistré : le rendu relit les chiffres importés. */
    #[LiveListener('resteAFaireEnregistre')]
    public function rafraichir(): void {}

    /** Dérive de la date du jalon saisie, en jours, depuis le point précédent s'il suivait le même jalon (même règle que le Domain). */
    public function deriveJalon(): int
    {
        $nouveau = $this->preRempli();
        $precedent = $nouveau->precedent?->jalon;
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $this->dateJalon);
        if (null === $precedent || null === $nouveau->jalon || $precedent->jalonId !== $nouveau->jalon->id || false === $date) {
            return 0;
        }

        return (int) $precedent->date->diff($date)->format('%r%a');
    }

    public function projet(): ProjetConsomme
    {
        try {
            $projet = ($this->voir)($this->projetId);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerSaisirPointHebdo($projet);

        return $projet;
    }

    public function preRempli(): PointHebdoPreRempli
    {
        $this->projet();

        return ($this->nouveau)(new PointHebdoNouveau($this->projetId));
    }

    /** Le point de la semaine : celui qui vient d'être publié, sinon celui qui existait déjà (proposé à la place d'un doublon). */
    public function pointDeLaSemaine(): ?PointEnregistre
    {
        return $this->publie ?? $this->preRempli()->existant;
    }

    /** Le pire des quatre niveaux saisis (le statut global ne peut pas être plus favorable sans justification). */
    public function pireAxe(): Statut
    {
        $pire = Statut::Vert;
        foreach ($this->niveaux as $niveau) {
            $statut = Statut::tryFrom($niveau) ?? Statut::Vert;
            $pire = $statut->gravite() > $pire->gravite() ? $statut : $pire;
        }

        return $pire;
    }

    public function justificationRequise(): bool
    {
        $plancher = $this->preRempli()->seuilCritique ? Statut::Rouge : $this->pireAxe();

        return (Statut::tryFrom($this->statutGlobal) ?? Statut::Vert)->gravite() < $plancher->gravite();
    }

    /** @return list<CotationSaisie> */
    private function cotationsSaisies(): array
    {
        return array_map(fn(Axe $axe): CotationSaisie => new CotationSaisie($axe->value, $this->niveaux[$axe->value] ?? '', $this->tendances[$axe->value] ?? ''), Axe::cases());
    }

    /** Les erreurs du Domain sont rattachées au champ de l'écran qui porte la valeur fautive. */
    private function champDe(string $champ): string
    {
        return match (true) {
            str_starts_with($champ, 'cotations') => 'cotations',
            // L'écran saisit les « notes » de la consigne dans le champ « synthèse ».
            'notes' === $champ => 'synthese',
            default => $champ,
        };
    }

    private function entierOuNull(string $texte): ?int
    {
        return 1 === preg_match('/^-?\d+$/', trim($texte)) ? (int) trim($texte) : null;
    }
}

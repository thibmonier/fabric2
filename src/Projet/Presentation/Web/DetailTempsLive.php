<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ConsulterTemps\ConsulterTemps;
use App\Projet\Application\ConsulterTemps\ConsulterTempsHandler;
use App\Projet\Application\ConsulterTemps\TempsDuProjet;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Détail des temps d'un projet (sous-écran « Temps ») : le découpage et la période se choisissent dans la page, l'adresse suit (`url: true`).
 * Même handler et même droit (PROJET_VOIR) que l'API ; aucun coût n'est lu. Une saisie invalide affiche son message et laisse la période par défaut.
 */
#[AsLiveComponent('DetailTempsLive', template: 'components/DetailTempsLive.html.twig')]
final class DetailTempsLive
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp(writable: true, url: true)]
    public string $decoupage = 'personne';

    /** Début de la période (jj/mm/aaaa) ; vide : les huit dernières semaines complètes. */
    #[LiveProp(writable: true, url: true)]
    public string $du = '';

    #[LiveProp(writable: true, url: true)]
    public string $au = '';

    /** @var array<string, string> message par champ, posé par le dernier rendu */
    public array $erreurs = [];

    private ?TempsDuProjet $resultat = null;

    public function __construct(private readonly DroitProjets $droit, private readonly VoirProjetHandler $voir, private readonly ConsulterTempsHandler $temps) {}

    /** Le droit se vérifie avant le rendu : une 404 levée dans Twig deviendrait une 500 (l'exception y est enveloppée). */
    #[PostHydrate]
    public function verifierLeDroit(): void
    {
        $this->temps();
    }

    public function temps(): TempsDuProjet
    {
        if (null !== $this->resultat) {
            return $this->resultat;
        }
        try {
            $projet = ($this->voir)($this->projetId);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);
        try {
            return $this->resultat = ($this->temps)(new ConsulterTemps($this->projetId, $this->decoupage, '' === $this->du ? null : $this->du, '' === $this->au ? null : $this->au));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;

            return $this->resultat = ($this->temps)(new ConsulterTemps($this->projetId));
        }
    }

    /** @return list<string> les découpages proposés, dans l'ordre de l'écran */
    public function decoupages(): array
    {
        return ['personne', 'profil', 'lot'];
    }
}

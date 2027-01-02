<?php

declare(strict_types=1);

// Story: US-007, US-033, US-063

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\LotsDuProjetHandler;
use App\Projet\Application\ResteAFaire\SaisirResteAFaire;
use App\Projet\Application\ResteAFaire\SaisirResteAFaireHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\LotResume;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Projet\Domain\ResteAFaireParProfil;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Domain\Jours;
use App\Shared\Domain\LibelleProfil;
use App\Statistiques\Domain\RessourcesLecture;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Saisie du reste à faire d'un lot, profil par profil (ADR-014) : une ligne par profil du référentiel, un seul enregistrement, tout ou rien.
 * Mêmes handlers et mêmes droits que l'API ; le projet est une propriété non écrivable (protégée par la somme de contrôle du composant),
 * le lot choisi est écrivable : il est donc vérifié contre les lots du projet, et chaque rendu ou action revérifie les droits.
 * La dernière saisie de chaque couple (lot, profil) fait foi ; une saisie sans profil reste « Non ventilé », jamais répartie.
 */
#[AsLiveComponent('SaisieResteAFaire', template: 'components/SaisieResteAFaire.html.twig')]
final class SaisieResteAFaire
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    /** Le lot affiché dans le formulaire ; vide tant que personne n'a choisi : le premier lot du projet. */
    #[LiveProp(writable: true)]
    public string $lot = '';

    /** @var array<string, array<string, string>> valeur tapée, par lot puis par code de profil */
    #[LiveProp(writable: true)]
    public array $valeurs = [];

    #[LiveProp(writable: true)]
    public string $commentaire = '';

    /** @var array<string, string> message par code de profil, posé par la dernière action */
    public array $erreurs = [];

    public ?string $erreurCommentaire = null;

    /** Le texte du bandeau de confirmation, posé par la dernière action réussie. */
    public ?string $confirmation = null;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly LotsDuProjetHandler $lots,
        private readonly HistoriqueResteAFaireHandler $historique,
        private readonly SaisirResteAFaireHandler $saisir,
        private readonly RessourcesLecture $ressources,
    ) {}

    /** Au premier rendu, chaque champ propose la valeur enregistrée du couple (lot, profil). */
    public function mount(string $projetId): void
    {
        $this->projetId = $projetId;
        foreach ($this->lotsDuProjet() as $lot) {
            // Le tableau du lot existe toujours : le chemin « valeurs.<lot>.<profil> » d'une mise à jour ne s'écrit que dans un tableau existant.
            $this->valeurs[$lot->id] = [];
            foreach ($this->dernieres($lot->id) as $profil => $saisie) {
                $this->valeurs[$lot->id][$profil] = ValeurSaisie::enSaisie($saisie->jours);
            }
        }
    }

    #[LiveAction]
    public function enregistrer(): void
    {
        $this->droit->exigerSaisirResteAFaire($this->projet());
        $lot = $this->lotCourant() ?? throw new NotFoundHttpException('Ce projet n\'a aucun lot.');
        $avant = ResteAFaireParProfil::depuis(($this->historique)($lot->id))->total();
        $aSaisir = $this->aSaisir($lot->id);
        if ([] !== $this->erreurs || [] === $aSaisir) {
            return;
        }
        $remplacee = $this->nonVentile($lot->id);
        try {
            foreach ($aSaisir as $profil => $jours) {
                $saisie = ($this->saisir)(new SaisirResteAFaire($lot->id, $jours, $this->commentaire, $this->auteur->code(), $profil));
                $this->valeurs[$lot->id][$profil] = ValeurSaisie::enSaisie($saisie->jours);
            }
        } catch (ResteAFaireInvalide $erreur) {
            $this->erreurCommentaire = $erreur->getMessage();

            return;
        }
        $this->confirmation = $this->texteConfirmation(\count($aSaisir), $lot, $avant, $remplacee);
        $this->emit('resteAFaireEnregistre');
    }

    /** @return list<LigneSaisie> une ligne par profil du référentiel, par libellé */
    public function lignes(): array
    {
        $lot = $this->lotCourant();
        if (null === $lot) {
            return [];
        }
        $dernieres = $this->dernieres($lot->id);
        $lignes = array_map(fn(string $profil): LigneSaisie => new LigneSaisie(
            $profil,
            LibelleProfil::de($profil),
            $dernieres[$profil] ?? null,
            $this->valeurs[$lot->id][$profil] ?? '',
            $this->erreurs[$profil] ?? null,
        ), $this->ressources->profils());
        usort($lignes, static fn(LigneSaisie $a, LigneSaisie $b): int => $a->libelle <=> $b->libelle);

        return $lignes;
    }

    /** @return list<LotResume> */
    public function lotsDuProjet(): array
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());

        return ($this->lots)($this->projetId);
    }

    public function lotCourant(): ?LotResume
    {
        $lots = $this->lotsDuProjet();
        if ([] === $lots) {
            return null;
        }
        $voulu = '' === $this->lot ? ($lots[0]->id ?? '') : $this->lot;
        foreach ($lots as $lot) {
            if ($lot->id === $voulu) {
                return $lot;
            }
        }

        throw new NotFoundHttpException('Ce lot n\'appartient pas à ce projet.');
    }

    public function peutSaisir(): bool
    {
        return $this->droit->peutSaisirResteAFaire($this->projet());
    }

    /** Le reste à faire sans profil d'un lot non ventilé : absent dès qu'un profil est saisi, il est alors remplacé (ADR-014). */
    public function nonVentile(string $lotId): ?ResteAFaire
    {
        $historique = ($this->historique)($lotId);
        $sansProfil = array_values(array_filter($historique, static fn(ResteAFaire $s): bool => null === $s->profilCode))[0] ?? null;
        $ventile = [] !== array_filter($historique, static fn(ResteAFaire $s): bool => null !== $s->profilCode);

        return null === $sansProfil || $ventile || 0 === Centiemes::depuis($sansProfil->jours) ? null : $sansProfil;
    }

    /** Total enregistré du lot (ADR-014) ; nul tant qu'un champ est en erreur ou que rien n'est saisi : jamais un zéro inventé. */
    public function totalLot(): ?string
    {
        $lot = $this->lotCourant();
        $reste = ResteAFaireParProfil::depuis(null === $lot ? [] : ($this->historique)($lot->id));

        return [] !== $this->erreurs || !$reste->estSaisi() ? null : Centiemes::texte($reste->total());
    }

    public function nombreProfilsSaisis(): int
    {
        $lot = $this->lotCourant();

        return null === $lot ? 0 : \count($this->dernieres($lot->id));
    }

    /** @return array<string, string> jours à enregistrer par profil : les champs remplis dont la valeur change ; les erreurs sont posées sur `$erreurs` */
    private function aSaisir(string $lotId): array
    {
        $dernieres = $this->dernieres($lotId);
        $aSaisir = [];
        foreach ($this->ressources->profils() as $profil) {
            $valeur = trim($this->valeurs[$lotId][$profil] ?? '');
            if (!ValeurSaisie::differe($valeur, isset($dernieres[$profil]) ? ValeurSaisie::enSaisie($dernieres[$profil]->jours) : null)) {
                continue;
            }
            $message = self::messageJours($valeur);
            null === $message ? $aSaisir[$profil] = $valeur : $this->erreurs[$profil] = $message;
        }

        return $aSaisir;
    }

    private static function messageJours(string $valeur): ?string
    {
        $texte = str_replace(',', '.', $valeur);
        try {
            Jours::depuis($texte);
        } catch (\RangeException $erreur) {
            return str_starts_with($texte, '-') ? 'Saisissez un nombre de jours supérieur ou égal à zéro.' : 'Le reste à faire ne dépasse pas 99 999,99 j.';
        } catch (\InvalidArgumentException $erreur) {
            return 1 === preg_match('/^\d+\.\d{3,}$/', $texte) ? 'Deux décimales au plus.' : 'Saisissez un nombre, par exemple 6 ou 6,5.';
        }

        return null;
    }

    /** @return array<string, ResteAFaire> la dernière saisie de chaque profil du lot */
    private function dernieres(string $lotId): array
    {
        $dernieres = [];
        foreach (($this->historique)($lotId) as $saisie) {
            null === $saisie->profilCode || isset($dernieres[$saisie->profilCode]) || $dernieres[$saisie->profilCode] = $saisie;
        }

        return $dernieres;
    }

    private function texteConfirmation(int $nombre, LotResume $lot, int $avant, ?ResteAFaire $remplacee): string
    {
        $apres = ResteAFaireParProfil::depuis(($this->historique)($lot->id))->total();
        $texte = \sprintf('%d %s pour le lot %s. ', $nombre, $nombre > 1 ? 'profils saisis' : 'profil saisi', $lot->libelle);
        if (null !== $remplacee) {
            $texte .= \sprintf('La saisie sans profil de %s j (%s) est remplacée ; ', JoursExtension::afficher(Centiemes::texte(Centiemes::depuis($remplacee->jours))), $remplacee->saisiLe->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m'));
        }
        $texte .= \sprintf('le total du lot passe de %s j à %s j. ', JoursExtension::afficher(Centiemes::texte($avant)), JoursExtension::afficher(Centiemes::texte($apres)));

        return $texte . 'L\'atterrissage, la marge et la confrontation sont recalculés.';
    }

    private function projet(): ProjetConsomme
    {
        try {
            return ($this->voir)($this->projetId);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}

<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Application\ResteAFaire;

use App\Projet\Domain\LotInconnu;
use App\Projet\Domain\LotRepository;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Projet\Domain\ResteAFaireRepository;
use App\Shared\Application\ProjetsModifies;
use App\Shared\Domain\Horloge;
use App\Shared\Domain\Jours;
use App\Statistiques\Domain\RessourcesLecture;

/**
 * Cas d'usage unique de l'écran (Live Component) et de l'API. Le droit PROJET_SAISIR_RESTE_A_FAIRE est exigé par l'appelant.
 * Les indicateurs relisent la dernière saisie à chaque lecture ; les alertes du projet sont recalculées en asynchrone (US-016).
 */
final readonly class SaisirResteAFaireHandler
{
    public const int COMMENTAIRE_MAX = 500;

    public function __construct(private ResteAFaireRepository $saisies, private LotRepository $lots, private Horloge $horloge, private ProjetsModifies $projets, private RessourcesLecture $ressources) {}

    /**
     * @throws LotInconnu
     * @throws ResteAFaireInvalide
     */
    public function __invoke(SaisirResteAFaire $commande): ResteAFaire
    {
        $projetId = $this->lots->projetIdDuLot($commande->lotId) ?? throw LotInconnu::pourId($commande->lotId);
        $saisie = new ResteAFaire($this->saisies->identifiantSuivant(), $commande->lotId, $this->profil($commande->profil), $this->jours($commande->jours), $this->commentaire($commande->commentaire), $commande->auteur, $this->horloge->maintenant());
        $this->saisies->ajouter($saisie);
        $this->projets->projet($projetId);

        return $saisie;
    }

    /**
     * Profil du référentiel (celui des besoins) ou aucun : un reste à faire sans profil reste « non ventilé » (ADR-014).
     *
     * @throws ResteAFaireInvalide
     */
    private function profil(?string $texte): ?string
    {
        $texte = trim($texte ?? '');
        if ('' === $texte) {
            return null;
        }

        return \in_array($texte, $this->ressources->profils(), true) ? $texte : throw ResteAFaireInvalide::profilInconnu();
    }

    /** @throws ResteAFaireInvalide */
    private function jours(string $texte): string
    {
        try {
            return Jours::depuis(str_replace(',', '.', $texte))->valeur;
        } catch (\InvalidArgumentException|\RangeException $erreur) {
            throw ResteAFaireInvalide::jours($erreur->getMessage(), $erreur);
        }
    }

    /** @throws ResteAFaireInvalide */
    private function commentaire(?string $texte): ?string
    {
        $texte = trim($texte ?? '');
        if (mb_strlen($texte) > self::COMMENTAIRE_MAX) {
            throw ResteAFaireInvalide::commentaireTropLong(self::COMMENTAIRE_MAX);
        }

        return '' === $texte ? null : $texte;
    }
}

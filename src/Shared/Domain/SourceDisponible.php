<?php

declare(strict_types=1);

// Story: US-068

namespace App\Shared\Domain;

/**
 * Règle « source disponible » (FR-055) : une source est indisponible quand son dernier import a échoué, ou quand aucun import n'a été appliqué
 * depuis plus que le seuil d'heures ouvrées (48 par défaut, réglage `source_indisponible` de la table `seuil`). Le temps vient de l'horloge injectée.
 * Les heures ouvrées sont celles du lundi au vendredi, jours civils de Paris ; jours fériés non connus (shortcut : à ajouter si le PO le demande).
 */
final readonly class SourceDisponible
{
    public const int SEUIL_PAR_DEFAUT_HEURES = 48;
    private const string FUSEAU = 'Europe/Paris';

    public function __construct(private Horloge $horloge, private float $seuilHeuresOuvrees = self::SEUIL_PAR_DEFAUT_HEURES) {}

    public function seuilEnHeures(): int
    {
        return (int) round($this->seuilHeuresOuvrees);
    }

    /** @return ?RaisonIndisponibilite null quand la source est disponible */
    public function raison(?\DateTimeImmutable $derniereValeur, bool $dernierImportEnEchec): ?RaisonIndisponibilite
    {
        return match (true) {
            $dernierImportEnEchec => RaisonIndisponibilite::ImportEnEchec,
            !$derniereValeur instanceof \DateTimeImmutable => RaisonIndisponibilite::AucuneDonnee,
            $this->heuresOuvrees($derniereValeur, $this->horloge->maintenant()) > $this->seuilHeuresOuvrees => RaisonIndisponibilite::AucunImportRecent,
            default => null,
        };
    }

    /** Heures écoulées entre deux instants, samedis et dimanches (heure de Paris) exclus. */
    public function heuresOuvrees(\DateTimeImmutable $debut, \DateTimeImmutable $fin): float
    {
        $zone = new \DateTimeZone(self::FUSEAU);
        $curseur = $debut->setTimezone($zone);
        $fin = $fin->setTimezone($zone);
        $secondes = 0;
        while ($curseur < $fin) {
            $minuit = $curseur->modify('tomorrow');
            $jusqua = $minuit < $fin ? $minuit : $fin;
            $secondes += (int) $curseur->format('N') <= 5 ? $jusqua->getTimestamp() - $curseur->getTimestamp() : 0;
            $curseur = $minuit;
        }

        return $secondes / 3600;
    }
}

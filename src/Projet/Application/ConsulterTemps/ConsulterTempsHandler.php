<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Application\ConsulterTemps;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\DateSaisie;
use App\Projet\Domain\DecoupageTemps;
use App\Projet\Domain\DetailTemps;
use App\Projet\Domain\PointHebdo;
use App\Projet\Domain\TempsDetailLecture;
use App\Projet\Domain\TempsNonSaisis;
use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\Horloge;

/**
 * Requête unique de l'écran « Temps » et de l'API. Le droit PROJET_VOIR est exigé par l'appelant. Aucun coût n'est lu ni affiché : pas de masquage à prévoir.
 * Les noms viennent du port FichesCollaborateurs (référentiel du module Integration), comme ceux du staffing.
 */
final readonly class ConsulterTempsHandler
{
    public const int SEMAINES_PAR_DEFAUT = 8;
    public const int SEMAINES_MAX = 52;

    public function __construct(private TempsDetailLecture $lecture, private FraicheurSources $sources, private Horloge $horloge) {}

    /** @throws ChampsInvalides un message par champ fautif (decoupage, du, au) */
    public function __invoke(ConsulterTemps $demande): TempsDuProjet
    {
        $courant = PointHebdo::lundiDe($this->horloge->maintenant());
        $decoupage = DecoupageTemps::depuis($demande->decoupage);
        $debut = null === $demande->du ? $courant->modify(\sprintf('-%d weeks', self::SEMAINES_PAR_DEFAUT)) : DateSaisie::depuis($demande->du);
        $fin = null === $demande->au ? $courant->modify('-1 day') : DateSaisie::depuis($demande->au);
        $erreurs = array_filter([
            'decoupage' => null === $decoupage ? 'Choisissez personne, profil ou lot.' : null,
            'du' => null === $debut ? 'Date attendue au format jj/mm/aaaa.' : null,
            'au' => $this->erreurFin($debut, $fin),
        ]);
        if ([] !== $erreurs || null === $decoupage || null === $debut || null === $fin) {
            throw new ChampsInvalides($erreurs);
        }
        $du = PointHebdo::lundiDe($debut);
        $au = PointHebdo::lundiDe($fin)->modify('+6 days');
        $lus = $this->lecture->lire($demande->projetId, $du, $au);
        $nonSaisis = TempsNonSaisis::depuis($lus->affectationsFermes, $lus->temps, $courant);

        return new TempsDuProjet($demande->projetId, $du, $au, DetailTemps::regrouper($decoupage, $this->lundis($du, $au), $lus->temps, $nonSaisis), $this->fraicheur());
    }

    private function erreurFin(?\DateTimeImmutable $debut, ?\DateTimeImmutable $fin): ?string
    {
        if (null === $fin) {
            return 'Date attendue au format jj/mm/aaaa.';
        }
        if (null === $debut) {
            return null;
        }
        $du = PointHebdo::lundiDe($debut);
        $au = PointHebdo::lundiDe($fin)->modify('+6 days');
        if ($au < $du) {
            return 'La date de fin doit être le jour du début ou après.';
        }

        return $au > $du->modify(\sprintf('+%d weeks -1 day', self::SEMAINES_MAX)) ? \sprintf('La période ne peut pas dépasser %d semaines.', self::SEMAINES_MAX) : null;
    }

    /** @return list<\DateTimeImmutable> */
    private function lundis(\DateTimeImmutable $du, \DateTimeImmutable $au): array
    {
        $lundis = [];
        for ($lundi = $du; $lundi <= $au; $lundi = $lundi->modify('+1 week')) {
            $lundis[] = $lundi;
        }

        return $lundis;
    }

    private function fraicheur(): ?\DateTimeImmutable
    {
        $dates = array_filter(array_map(static fn(FraicheurSource $s): ?\DateTimeImmutable => $s->derniereLe, $this->sources->parSource()));

        return [] === $dates ? null : max($dates);
    }
}

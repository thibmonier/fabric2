<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Domain\Quantite;

/** La tendance sur six mois d'un chiffre, telle que le graphique et les libellés de mois la lisent. Aucun calcul de chiffre ici. */
final readonly class TendanceChiffreVue
{
    private const array MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const array MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    public function __construct(private ChiffreBu $chiffre) {}

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn($p): string => self::libelleMois($p->mois), $this->chiffre->tendance);
    }

    /** @return list<string> */
    public function libellesMois(): array
    {
        return array_map(static fn($p): string => self::libelleMois($p->mois, true), $this->chiffre->tendance);
    }

    /** @return list<array<string, mixed>> */
    public function series(): array
    {
        $valeurs = array_map(static fn($p): ?float => null === $p->valeur ? null : (float) $p->valeur->enTexte(), $this->chiffre->tendance);
        $series = [['nom' => $this->chiffre->libelle, 'jeton' => '--chart-1', 'trait' => 'plein', 'valeurs' => $valeurs]];
        foreach ([['Cible', $this->chiffre->cibleMin], ['Cible haute', $this->chiffre->cibleMax]] as [$nom, $cible]) {
            if (null !== $cible) {
                $series[] = ['nom' => $nom, 'jeton' => '--chart-neutral', 'trait' => 'pointille', 'valeurs' => array_fill(0, \count($valeurs), (float) $cible->enTexte())];
            }
        }

        return $series;
    }

    public function aUneTendance(): bool
    {
        return array_any($this->chiffre->tendance, static fn($p): bool => null !== $p->valeur);
    }

    /** « Décembre 2026 » : le dernier mois de la tendance. */
    public function moisCourant(): string
    {
        $mois = $this->chiffre->tendance[\count($this->chiffre->tendance) - 1]->mois ?? '0000-01';

        return self::MOIS_LONGS[(int) substr($mois, 5, 2) - 1] . ' ' . substr($mois, 0, 4);
    }

    /** @return ?array{string, Quantite} le mois d'avant (« décembre ») et sa valeur, quand il en a une */
    public function precedent(): ?array
    {
        $point = $this->chiffre->tendance[\count($this->chiffre->tendance) - 2] ?? null;

        return null === $point || null === $point->valeur ? null : [self::MOIS_LONGS[(int) substr($point->mois, 5, 2) - 1], $point->valeur];
    }

    private static function libelleMois(string $cle, bool $long = false): string
    {
        $mois = (int) substr($cle, 5, 2);

        return $long ? self::MOIS_COURTS[$mois - 1] . ' ' . substr($cle, 0, 4) : self::MOIS_COURTS[$mois - 1];
    }
}

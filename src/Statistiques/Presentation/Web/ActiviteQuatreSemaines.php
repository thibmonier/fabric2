<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Presentation\Web;

use App\Statistiques\Application\ActiviteQuatreSemaines\ActiviteQuatreSemaines as Activite;
use App\Statistiques\Application\ActiviteQuatreSemaines\SemaineActivite;
use App\Statistiques\Domain\NiveauIntercontrat;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Carte « Staffing et ressources » de l'accueil du directeur : barres empilées par semaine et alertes d'intercontrat.
 * Les données viennent du handler de l'accueil (même droit ACTIVITE_VOIR que l'API) ; ici, seulement la mise en forme.
 */
#[AsTwigComponent('ActiviteQuatreSemaines', template: 'components/ActiviteQuatreSemaines.html.twig')]
final class ActiviteQuatreSemaines
{
    public Activite $activite;

    /** @return list<string> */
    public function categories(): array
    {
        return array_map(static fn(SemaineActivite $s): string => \sprintf('S%d · %s', $s->numero, $s->debut->format('d/m')), $this->activite->semaines);
    }

    /** @return list<array<string, mixed>> */
    public function series(): array
    {
        $semaines = $this->activite->semaines;
        $effectifs = static fn(callable $f): array => array_map($f, $semaines);

        return [
            ['nom' => 'Ferme', 'jeton' => '--chart-1', 'etiquette' => '--chart-surface', 'valeurs' => $effectifs(static fn(SemaineActivite $s): int => $s->ferme)],
            ['nom' => 'Provisoire', 'jeton' => '--chart-3', 'valeurs' => $effectifs(static fn(SemaineActivite $s): int => $s->provisoire)],
            ['nom' => 'Congés', 'jeton' => '--chart-neutral', 'contour' => true, 'valeurs' => $effectifs(static fn(SemaineActivite $s): int => $s->conges)],
            ['nom' => 'Sans mission', 'jeton' => '--chart-2', 'valeurs' => $effectifs(static fn(SemaineActivite $s): int => $s->sansMission)],
        ];
    }

    /** @return list<string> taux et état de chaque semaine, écrits en fin de barre */
    public function annotations(): array
    {
        return array_map(static fn(SemaineActivite $s): string => null === $s->taux ? '' : self::pourcent($s) . (NiveauIntercontrat::Normal === $s->niveau ? '' : ' · ' . mb_strtolower($s->niveau->libelle())), $this->activite->semaines);
    }

    /** @return list<array{entete: string, valeurs: list<string>}> */
    public function complements(): array
    {
        return [
            ['entete' => 'Intercontrat', 'valeurs' => array_map(static fn(SemaineActivite $s): string => null === $s->taux ? 'non calculé' : self::pourcent($s), $this->activite->semaines)],
            ['entete' => 'Niveau', 'valeurs' => array_map(static fn(SemaineActivite $s): string => null === $s->taux ? 'non calculé' : $s->niveau->libelle(), $this->activite->semaines)],
        ];
    }

    private static function pourcent(SemaineActivite $s): string
    {
        return number_format((float) ($s->taux?->pourcentage->enTexte() ?? '0'), 2, ',', ' ') . ' %';
    }
}

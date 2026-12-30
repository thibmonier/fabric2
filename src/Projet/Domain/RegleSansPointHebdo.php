<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Point hebdomadaire absent : aucun point pour la semaine en cours, N jours après le lundi (3 par défaut : le jeudi). Sans point antérieur, rien n'est attendu. */
final readonly class RegleSansPointHebdo implements RegleAlerte
{
    public const string CODE = 'point_hebdo_manquant';

    public function code(): string
    {
        return self::CODE;
    }

    public function evaluer(FaitsProjet $faits, SeuilsRegle $seuils): ?ResultatRegle
    {
        if (!$faits->pointSuivi || $faits->pointDeLaSemaine || null === $seuils->orange) {
            return null;
        }
        $jours = $faits->joursDepuisLundi * 100;
        if ($jours < $seuils->orange) {
            return null;
        }

        return new ResultatRegle(
            self::CODE,
            NiveauAlerte::Orange,
            Centiemes::texte($jours),
            Centiemes::texte($seuils->orange),
            'jours',
            'Aucun point hebdomadaire enregistré pour la semaine en cours.',
        );
    }
}

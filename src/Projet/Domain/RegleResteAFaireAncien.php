<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Reste à faire non actualisé : dernière saisie plus ancienne que le seuil (14 jours à surveiller, 28 critique par défaut). Jamais saisi : aucune référence. */
final readonly class RegleResteAFaireAncien implements RegleAlerte
{
    public const string CODE = 'reste_a_faire_ancien';

    public function code(): string
    {
        return self::CODE;
    }

    public function evaluer(FaitsProjet $faits, SeuilsRegle $seuils): ?ResultatRegle
    {
        if (null === $faits->joursDepuisResteAFaire) {
            return null;
        }
        $jours = $faits->joursDepuisResteAFaire * 100;
        $niveau = $seuils->niveau($jours);
        if (null === $niveau) {
            return null;
        }

        return new ResultatRegle(
            self::CODE,
            $niveau,
            Centiemes::texte($jours),
            Centiemes::texte($seuils->pour($niveau)),
            'jours',
            \sprintf('Dernière saisie du reste à faire il y a %d jours.', $faits->joursDepuisResteAFaire),
        );
    }
}

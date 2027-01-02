<?php

declare(strict_types=1);

// Story: US-047

namespace App\Statistiques\Domain;

/** Port de lecture des besoins déclarés et de leur couverture ; les droits sont exigés par l'appelant. */
interface BesoinsLecture
{
    /**
     * Une ligne par besoin et par semaine dont le lundi est compris entre les deux dates (incluses), triée par semaine puis profil.
     *
     * @return list<LigneCouverture>
     */
    public function couvertures(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null, ?string $projetId = null, ?FiltreAffectations $affectations = null): array;
}

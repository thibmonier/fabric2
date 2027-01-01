<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/** Port de lecture du détail des temps ; le droit PROJET_VOIR est exigé par l'appelant. */
interface TempsDetailLecture
{
    /**
     * Temps du projet dont le jour tombe entre `$du` (un lundi) et `$au` (un dimanche), regroupés par personne, lot et semaine,
     * et affectations fermes dont la semaine est dans la même période.
     */
    public function lire(string $projetId, \DateTimeImmutable $du, \DateTimeImmutable $au): TempsLus;
}

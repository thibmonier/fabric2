<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Domain;

interface TempsSemaineLecture
{
    /**
     * Pour la semaine du lundi donné : les jours de temps saisis (lundi au dimanche) et les jours affectés fermes, par projet.
     *
     * @param list<string> $projetIds
     *
     * @return array<string, array{saisis: string, attendus: string}> décimaux en texte à deux décimales ; un projet inconnu est absent
     */
    public function parProjet(array $projetIds, \DateTimeImmutable $lundi): array;
}

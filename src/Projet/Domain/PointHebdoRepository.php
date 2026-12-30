<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Domain;

interface PointHebdoRepository
{
    public function identifiantSuivant(): string;

    /** @throws PointHebdoDejaEnregistre un point existe déjà pour ce projet et cette semaine (UNIQUE en base) */
    public function ajouter(PointHebdo $point): void;

    public function deLaSemaine(string $projetId, \DateTimeImmutable $semaine): ?PointHebdo;

    /** Le dernier point d'une semaine strictement antérieure à `$avant`. */
    public function precedent(string $projetId, \DateTimeImmutable $avant): ?PointHebdo;

    /** @return list<PointHebdo> le plus récent en premier */
    public function historique(string $projetId): array;

    /**
     * Parmi ces projets, ceux dont le point de la semaine est enregistré (une seule requête).
     *
     * @param list<string> $projetIds
     *
     * @return list<string>
     */
    public function projetsAvecPoint(array $projetIds, \DateTimeImmutable $semaine): array;
}

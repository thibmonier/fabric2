<?php

declare(strict_types=1);

// Story: US-002, US-004, US-005

namespace App\Integration\Domain;

interface ImportRepository
{
    public function prochaineIdentite(): string;

    public function enregistrer(Import $import): void;

    public function parId(string $id): ?Import;

    /** Le lot déjà reçu pour cette source (même empreinte), quel que soit son statut. */
    public function parEmpreinte(Source $source, string $empreinte): ?Import;

    /** Un import « reçu » ou « validé » existe pour cette source (et ce type, s'il est donné) : un second est refusé (409). */
    public function enCoursPour(Source $source, ?TypeObjet $type = null): bool;

    /** @return list<Import> les plus récents d'abord */
    public function derniers(int $nombre): array;

    /** Le plus récent import de la source (par code), ou seulement le dernier appliqué : la carte Float de l'écran Imports. */
    public function dernierDeLaSource(string $code, bool $appliqueSeulement = false): ?Import;

    /** @return list<Import> les imports terminés dont le fichier brut est encore conservé et dont le dépôt remonte à avant la limite */
    public function avecFichierRecuAvant(\DateTimeImmutable $limite): array;

    /** @param list<ProblemeLigne> $problemes */
    public function ajouterAnomalies(Import $import, array $problemes): void;

    /** @return list<Anomalie> par numéro de ligne */
    public function anomaliesDe(Import $import, int $limite): array;

    /** Au (re)traitement : les anomalies ouvertes sont mises « résolues » ; celles qui se reproduisent sont rouvertes par {@see ajouterAnomalies}. */
    public function marquerAnomaliesResolues(Import $import): void;

    /** Retire les anomalies « résolues » que le traitement vient de reproduire (même ligne, même type) : pas de doublon. */
    public function fusionnerAnomaliesRepetees(Import $import): void;

    /**
     * @param list<Import> $imports
     *
     * @return array<string, int> nombre d'anomalies ouvertes (non résolues) par identifiant d'import (0 compris)
     */
    public function nombresAnomalies(array $imports): array;
}

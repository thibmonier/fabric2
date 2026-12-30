<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Domain;

/** Fil en ajout seul : aucune méthode ne modifie ni ne supprime une note. */
interface NoteRepository
{
    public function identifiantSuivant(): string;

    public function ajouter(Note $note): void;

    /**
     * @param ?string $recherche mots à trouver dans le contenu (plein texte)
     *
     * @return list<Note> la plus récente en premier
     */
    public function fil(string $projetId, ?string $recherche, ?TypeNote $type): array;

    /** @return array<string, int> nombre de notes du projet par type (clés : valeurs de TypeNote, toutes présentes) */
    public function decompte(string $projetId): array;

    /**
     * Les actions de ces projets dont l'échéance est comprise entre `$depuis` (inclus) et `$avant` (exclu), la plus ancienne d'abord.
     *
     * @param list<string> $projetIds
     *
     * @return list<Note>
     */
    public function actionsEchues(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant): array;
}

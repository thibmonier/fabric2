<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\FilNotes;

final readonly class FilDesNotes
{
    /**
     * @param list<NoteVue>      $notes     celles qui correspondent à la recherche et au filtre
     * @param array<string, int> $decompte  nombre de notes du projet par type, avant recherche et filtre
     */
    public function __construct(public array $notes, public array $decompte, public int $total) {}
}

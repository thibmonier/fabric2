<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\FilNotes;

use App\Projet\Domain\Note;

/** Une note et, pour une action dont l'échéance est passée, le nombre de jours depuis lesquels elle est échue. */
final readonly class NoteVue
{
    public function __construct(public Note $note, public ?int $echueDepuisJours) {}
}

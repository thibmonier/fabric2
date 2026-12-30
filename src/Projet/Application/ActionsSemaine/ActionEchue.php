<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\ActionsSemaine;

use App\Projet\Domain\Note;

/** Une action d'un fil de notes dont l'échéance est passée, avec le nom du projet qui la porte. */
final readonly class ActionEchue
{
    public function __construct(public Note $note, public string $projetId, public string $projetNom) {}
}

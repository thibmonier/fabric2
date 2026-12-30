<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\TypeNote;

/** Le port des notes, en mémoire : la recherche est une simple inclusion sans casse (la vraie, plein texte, est testée sur PostgreSQL). */
final class NotesEnMemoire implements NoteRepository
{
    /** @var list<Note> */
    public array $notes = [];

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0004-7000-8000-%012d', \count($this->notes) + 1);
    }

    public function ajouter(Note $note): void
    {
        $this->notes[] = $note;
    }

    public function fil(string $projetId, ?string $recherche, ?TypeNote $type): array
    {
        $notes = array_filter($this->notes, static fn(Note $n): bool => $n->projetId === $projetId
            && (null === $type || $n->type === $type)
            && (null === $recherche || false !== mb_stripos($n->contenu, $recherche)));

        return array_reverse(array_values($notes));
    }

    public function decompte(string $projetId): array
    {
        $decompte = ['note' => 0, 'decision' => 0, 'action' => 0];
        foreach ($this->notes as $note) {
            if ($note->projetId === $projetId) {
                ++$decompte[$note->type->value];
            }
        }

        return $decompte;
    }

    public function actionsEchues(array $projetIds, \DateTimeImmutable $depuis, \DateTimeImmutable $avant): array
    {
        $actions = array_values(array_filter($this->notes, static fn(Note $n): bool => TypeNote::Action === $n->type
            && \in_array($n->projetId, $projetIds, true)
            && null !== $n->echeance && $n->echeance >= $depuis && $n->echeance < $avant));
        usort($actions, static fn(Note $a, Note $b): int => $a->echeance <=> $b->echeance);

        return $actions;
    }
}

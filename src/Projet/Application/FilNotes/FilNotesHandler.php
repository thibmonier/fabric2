<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\FilNotes;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\TypeNote;
use App\Shared\Domain\Horloge;

final readonly class FilNotesHandler
{
    public function __construct(private NoteRepository $notes, private Horloge $horloge) {}

    /** @throws ChampsInvalides */
    public function __invoke(FilNotes $requete): FilDesNotes
    {
        $type = null === $requete->type || '' === $requete->type ? null : (TypeNote::tryFrom($requete->type) ?? throw new ChampsInvalides(['type' => 'Le type est « note », « decision » ou « action ».']));
        $recherche = trim($requete->recherche ?? '');
        $notes = $this->notes->fil($requete->projetId, '' === $recherche ? null : $recherche, $type);
        $decompte = $this->notes->decompte($requete->projetId);
        $aujourdhui = $this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->setTime(0, 0);

        return new FilDesNotes(array_map(fn(Note $note): NoteVue => new NoteVue($note, $this->echueDepuis($note, $aujourdhui)), $notes), $decompte, array_sum($decompte));
    }

    private function echueDepuis(Note $note, \DateTimeImmutable $aujourdhui): ?int
    {
        if (null === $note->echeance || $note->echeance >= $aujourdhui) {
            return null;
        }

        return (int) $note->echeance->diff($aujourdhui)->days;
    }
}

<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Application\AjouterNote;

use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\DateSaisie;
use App\Projet\Domain\Note;
use App\Projet\Domain\NoteRepository;
use App\Projet\Domain\TypeNote;
use App\Shared\Domain\Horloge;

/**
 * Cas d'usage unique de l'écran (Live Component) et de l'API. Le droit PROJET_NOTER est exigé par l'appelant.
 * Le contenu n'est jamais journalisé : ni ici ni dans les messages d'erreur.
 */
final readonly class AjouterNoteHandler
{
    public const int CONTENU_MAX = 2000;

    public function __construct(private NoteRepository $notes, private Horloge $horloge) {}

    /** @throws ChampsInvalides */
    public function __invoke(AjouterNote $commande): Note
    {
        $erreurs = [];
        $type = TypeNote::tryFrom($commande->type);
        null !== $type || $erreurs['type'] = 'Le type est « note », « decision » ou « action ».';
        $contenu = trim($commande->contenu);
        $erreurs += $this->erreurContenu($contenu);
        $action = TypeNote::Action === $type;
        $echeance = $action && null !== $commande->echeance && '' !== trim($commande->echeance) ? DateSaisie::depuis($commande->echeance) : null;
        if ($action && null === $echeance && '' !== trim($commande->echeance ?? '')) {
            $erreurs['echeance'] = 'Date attendue au format jj/mm/aaaa.';
        }
        if ([] !== $erreurs || null === $type) {
            throw new ChampsInvalides($erreurs);
        }
        $responsable = $action && '' !== trim($commande->responsable ?? '') ? trim((string) $commande->responsable) : null;
        $note = new Note($this->notes->identifiantSuivant(), $commande->projetId, $type, $contenu, $commande->auteur, $this->horloge->maintenant(), $responsable, $echeance);
        $this->notes->ajouter($note);

        return $note;
    }

    /** @return array<string, string> */
    private function erreurContenu(string $contenu): array
    {
        if ('' === $contenu) {
            return ['contenu' => 'Le contenu est obligatoire : une note vide est refusée.'];
        }

        return mb_strlen($contenu) > self::CONTENU_MAX ? ['contenu' => \sprintf('Le contenu ne dépasse pas %d caractères.', self::CONTENU_MAX)] : [];
    }
}

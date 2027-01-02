<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

/** Saisie refusée : `champ` désigne le champ fautif (« jours », « commentaire », « profil ») pour que l'écran et l'API l'affichent dessus. */
final class ResteAFaireInvalide extends \DomainException
{
    private function __construct(public readonly string $champ, string $message, ?\Throwable $precedent = null)
    {
        parent::__construct($message, 0, $precedent);
    }

    public static function jours(string $message, \Throwable $precedent): self
    {
        return new self('jours', $message, $precedent);
    }

    public static function profilInconnu(): self
    {
        return new self('profil', 'Choisissez un profil dans la liste.');
    }

    public static function commentaireTropLong(int $max): self
    {
        return new self('commentaire', \sprintf('Le commentaire ne dépasse pas %d caractères.', $max));
    }
}

<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Le fichier ne peut pas être importé du tout : rejet sans rien écrire (CA-4). Le message s'affiche tel quel. */
final class FichierInvalide extends \DomainException
{
    public const int TAILLE_MAX_OCTETS = 10 * 1024 * 1024;

    public static function tropVolumineux(): self
    {
        return new self('Le fichier dépasse la taille maximale de 10 Mo.');
    }

    public static function sourceTropVolumineuse(): self
    {
        return new self('La source renvoie trop de lignes pour un seul import : import rejeté.');
    }

    public static function illisible(): self
    {
        return new self('Le fichier est illisible ou vide.');
    }

    public static function ligneTropLongue(): self
    {
        return new self('Une ligne du fichier est trop longue (65 535 octets au plus).');
    }

    public static function nonUtf8(): self
    {
        return new self('Le fichier doit être encodé en UTF-8.');
    }

    public static function enTetesManquants(string ...$manquants): self
    {
        return new self(\sprintf('En-têtes manquants : %s. Le séparateur attendu est « ; ».', implode(', ', $manquants)));
    }

    public static function pasUnCsv(): self
    {
        return new self('Seuls les fichiers CSV (.csv) sont acceptés.');
    }

    public static function dejaDeposeSousUnAutreType(TypeObjet $type): self
    {
        return new self(\sprintf('Ce fichier a déjà été déposé comme « %s » pour cette source.', $type->value));
    }

    public static function typeInconnu(string $type): self
    {
        return new self(\sprintf('Type d\'objet inconnu : « %s ».', SaisieBornee::de($type)));
    }

    public static function absent(): self
    {
        return new self('Aucun fichier n\'a été reçu.');
    }

    public static function sourceSansFichier(string $libelle): self
    {
        return new self(\sprintf('La source « %s » est lue par son API : on n\'y dépose pas de fichier, lancez l\'import depuis sa carte.', $libelle));
    }

    /** Import par API (Float) : la source n'a pas pu être lue ; la cause précise est dans le journal, jamais le jeton. */
    public static function sourceInaccessible(string $source): self
    {
        return new self(\sprintf('La source « %s » n\'a pas pu être lue : import rejeté, consulter le journal.', $source));
    }

    /** Export « people » de Float (US-067) : l'en-tête attendu n'est pas dans les premières lignes. */
    public static function enTetePeopleAbsent(): self
    {
        return new self('L\'en-tête « Name,Role,Department,Task,Project,Client,Time off,Notes » suivi des semaines est introuvable : ce n\'est pas un export « people » de Float.');
    }

    public static function semaineNonLundi(string $libelle): self
    {
        return new self(\sprintf('La semaine « %s » de l\'en-tête n\'est pas un lundi ou n\'est pas une date « 28 Dec 2026 ».', $libelle));
    }

    public static function tropDeSemaines(): self
    {
        return new self('L\'en-tête compte plus de 12 semaines : exportez 12 semaines au plus.');
    }

    public static function tropDeLignes(): self
    {
        return new self('Le fichier compte trop de lignes pour un seul import (200 000 au plus).');
    }

    /** Le numéro seul est donné : le contenu de la ligne est une donnée personnelle, jamais reproduite. */
    public static function ligneFautive(int $numero, string $raison): self
    {
        return new self(\sprintf('Ligne %d : %s.', $numero, $raison));
    }
}

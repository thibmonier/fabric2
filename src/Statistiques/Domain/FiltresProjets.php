<?php

declare(strict_types=1);

// Story: US-057, US-058

namespace App\Statistiques\Domain;

/** Filtres du dashboard Projets et de son API : santé, type de projet, client (identifiant) et chef de projet (code), tous facultatifs (US-058). */
final readonly class FiltresProjets
{
    /** Types connus des projets importés (règle d'import) : le filtre n'en propose pas d'autres. */
    public const array TYPES = ['forfait' => 'Forfait', 'regie' => 'Régie'];

    private function __construct(public ?SanteProjet $sante, public ?string $type, public ?string $client, public ?string $chefProjet) {}

    /** @throws \InvalidArgumentException santé, type, client ou chef hors de ce que l'écran propose */
    public static function depuis(?string $sante, ?string $type, ?string $client, ?string $chefProjet): self
    {
        [$sante, $type, $client, $chefProjet] = [self::ou($sante), self::ou($type), self::ou($client), self::ou($chefProjet)];
        if (null !== $type && !isset(self::TYPES[$type])) {
            throw new \InvalidArgumentException('Type de projet inconnu : forfait ou regie attendu.');
        }
        if (null !== $client && 1 !== preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $client)) {
            throw new \InvalidArgumentException('Client inconnu : un identifiant attendu.');
        }
        if (null !== $chefProjet && 1 !== preg_match('/^[A-Za-z0-9._-]{1,40}$/', $chefProjet)) {
            throw new \InvalidArgumentException('Chef de projet inconnu : un code attendu.');
        }

        return new self(null === $sante ? null : SanteProjet::depuisCode($sante), $type, $client, $chefProjet);
    }

    public function estActif(): bool
    {
        return null !== $this->sante || null !== $this->type || null !== $this->client || null !== $this->chefProjet;
    }

    private static function ou(?string $valeur): ?string
    {
        return '' === $valeur ? null : $valeur;
    }
}

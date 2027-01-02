<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Domain;

/**
 * Reste à faire d'un projet ventilé par profil, en centièmes de jour (ADR-014) : la dernière saisie de chaque couple (lot, profil) fait foi ;
 * dès qu'un lot a une saisie par profil, ses saisies sans profil ne comptent plus ; le reste sans profil d'un lot non ventilé reste « non ventilé »,
 * jamais réparti entre les profils.
 */
final readonly class ResteAFaireParProfil
{
    /** @param array<string, int> $parProfil centièmes de jour par code de profil */
    private function __construct(public array $parProfil, public int $nonVentile, private bool $saisi) {}

    /** @param iterable<ResteAFaire> $saisies l'historique du projet, dans n'importe quel ordre */
    public static function depuis(iterable $saisies): self
    {
        $derniers = [];
        foreach ($saisies as $saisie) {
            $cle = $saisie->lotId . '|' . ($saisie->profilCode ?? '');
            if (!isset($derniers[$cle]) || [$saisie->saisiLe, $saisie->id] > [$derniers[$cle]->saisiLe, $derniers[$cle]->id]) {
                $derniers[$cle] = $saisie;
            }
        }
        $lotsVentiles = [];
        foreach ($derniers as $saisie) {
            null !== $saisie->profilCode && $lotsVentiles[$saisie->lotId] = true;
        }
        $parProfil = [];
        $nonVentile = 0;
        foreach ($derniers as $saisie) {
            $jours = Centiemes::depuis($saisie->jours);
            if (null !== $saisie->profilCode) {
                $parProfil[$saisie->profilCode] = ($parProfil[$saisie->profilCode] ?? 0) + $jours;
            } elseif (!isset($lotsVentiles[$saisie->lotId])) {
                $nonVentile += $jours;
            }
        }
        ksort($parProfil);

        return new self($parProfil, $nonVentile, [] !== $derniers);
    }

    /** Au moins une saisie compte : sinon le reste à faire n'est pas saisi, jamais zéro. */
    public function estSaisi(): bool
    {
        return $this->saisi;
    }

    /** Une ligne « Non ventilé » n'existe que s'il y a des jours à ventiler. */
    public function aUnNonVentile(): bool
    {
        return $this->nonVentile > 0;
    }

    public function total(): int
    {
        return array_sum($this->parProfil) + $this->nonVentile;
    }
}

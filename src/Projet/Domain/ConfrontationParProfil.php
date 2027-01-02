<?php

declare(strict_types=1);

// Story: US-063

namespace App\Projet\Domain;

/**
 * Confrontation du staffing et du reste à faire profil par profil (ADR-014) : EcartStaffing et FinResultante (US-061) appliquées à chaque profil sur ses propres affectations.
 * Le total du projet porte le reste à faire saisi (profils et non ventilé) contre les affectations des profils saisis ; sans aucun profil saisi, contre toutes les affectations.
 */
final readonly class ConfrontationParProfil
{
    /** @param list<LigneConfrontation> $lignes par profil, « sans profil » en dernier */
    private function __construct(public array $lignes, public int $nonVentile, public ?LigneConfrontation $total) {}

    /** @param iterable<AffectationSemaine> $affectations l'horizon lu, tous profils confondus */
    public static function calculer(ResteAFaireParProfil $reste, iterable $affectations): self
    {
        $parProfil = [];
        foreach ($affectations as $affectation) {
            $parProfil[$affectation->profil ?? ''][] = $affectation;
        }
        $codes = array_unique([...array_keys($reste->parProfil), ...array_keys($parProfil)]);
        usort($codes, static fn(string|int $a, string|int $b): int => ['' === (string) $a, (string) $a] <=> ['' === (string) $b, (string) $b]);

        $lignes = [];
        foreach ($codes as $code) {
            $code = (string) $code;
            $lignes[] = LigneConfrontation::de('' === $code ? null : $code, $reste->parProfil[$code] ?? null, SemaineAffectee::depuis($parProfil[$code] ?? []));
        }

        return new self($lignes, $reste->nonVentile, self::total($reste, $parProfil));
    }

    public function ligne(?string $profil): ?LigneConfrontation
    {
        foreach ($this->lignes as $ligne) {
            if ($ligne->profil === $profil) {
                return $ligne;
            }
        }

        return null;
    }

    /** @return list<LigneConfrontation> les profils dont le reste à faire est saisi */
    public function lignesAvecResteAFaire(): array
    {
        return array_values(array_filter($this->lignes, static fn(LigneConfrontation $l): bool => null !== $l->reste));
    }

    /** @param array<string, list<AffectationSemaine>> $parProfil */
    private static function total(ResteAFaireParProfil $reste, array $parProfil): ?LigneConfrontation
    {
        if (!$reste->estSaisi()) {
            return null;
        }
        $retenues = [] === $reste->parProfil ? $parProfil : array_intersect_key($parProfil, $reste->parProfil);

        return LigneConfrontation::de(null, $reste->total(), SemaineAffectee::depuis(array_merge([], ...array_values($retenues))));
    }
}

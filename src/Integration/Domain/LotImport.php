<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/**
 * Lot au format commun produit par un adaptateur, quelle que soit la source (ADR-004).
 * Les lignes sont lues au fil de l'eau : un lot ne se parcourt qu'une fois.
 */
final readonly class LotImport
{
    /**
     * @param iterable<LigneImport> $lignes
     * @param ?\DateTimeImmutable   $donneesAu date à laquelle la source a produit ces données, quand elle la dit (export Float) ; sinon l'import date de son application
     */
    public function __construct(public string $source, public TypeObjet $type, public iterable $lignes, public ?\DateTimeImmutable $donneesAu = null) {}

    /**
     * @param positive-int $taille
     *
     * @return \Generator<int, list<LigneImport>>
     */
    public function paquets(int $taille): \Generator
    {
        $paquet = [];
        foreach ($this->lignes as $ligne) {
            $paquet[] = $ligne;
            if (\count($paquet) === $taille) {
                yield $paquet;
                $paquet = [];
            }
        }
        if ([] !== $paquet) {
            yield $paquet;
        }
    }
}

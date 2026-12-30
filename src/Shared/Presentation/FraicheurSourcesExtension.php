<?php

declare(strict_types=1);

// Story: US-023

namespace App\Shared\Presentation;

use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\Horloge;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `fraicheur_sources()` : la mention de fraîcheur des écrans de chiffres. Une seule liste de sources, tenue ici pour tous les écrans (modèle : DernierImportExtension). */
final class FraicheurSourcesExtension extends AbstractExtension
{
    /** Sources affichées, dans l'ordre de la maquette : code de la base => clé et libellé. Les autres sources (export CSV de Float) ne s'affichent pas. */
    private const array AFFICHEES = ['csv_everwin' => ['everwin', 'Everwin'], 'float_api' => ['float', 'Float']];

    public function __construct(private readonly FraicheurSources $fraicheur, private readonly Horloge $horloge) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('fraicheur_sources', $this->sources(...))];
    }

    /** @return list<FraicheurSourceVue> */
    public function sources(): array
    {
        $parCode = [];
        foreach ($this->fraicheur->parSource() as $source) {
            $parCode[$source->code] = $source;
        }

        return array_values(array_map(fn(string $code): FraicheurSourceVue => $this->vue($code, $parCode[$code] ?? null), array_keys(self::AFFICHEES)));
    }

    private function vue(string $code, ?FraicheurSource $source): FraicheurSourceVue
    {
        [$cle, $libelle] = self::AFFICHEES[$code];
        $derniere = $source?->derniereLe;
        $jours = $derniere instanceof \DateTimeImmutable ? intdiv(max(0, $this->horloge->maintenant()->getTimestamp() - $derniere->getTimestamp()), 86_400) : 0;

        return new FraicheurSourceVue($cle, $libelle, $derniere, $source?->ancienne ?? false, $jours);
    }
}

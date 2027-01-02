<?php

declare(strict_types=1);

// Story: US-023, US-068

namespace App\Shared\Presentation;

use App\Shared\Application\FraicheurSource;
use App\Shared\Application\FraicheurSources;
use App\Shared\Domain\Horloge;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `fraicheur_sources()` : la mention de fraîcheur des écrans de chiffres. Une seule liste de sources, tenue ici pour tous les écrans (modèle : DernierImportExtension). */
final class FraicheurSourcesExtension extends AbstractExtension
{
    /**
     * Sources affichées, dans l'ordre de la maquette : clé => libellé et codes de la base. Une tuile prend la plus récente de ses sources (Float : API ou export CSV « people », US-067).
     * Les autres sources ne s'affichent pas.
     */
    private const array AFFICHEES = ['everwin' => ['Everwin', ['csv_everwin']], 'float' => ['Float', ['float_api', 'float-people']]];

    public function __construct(private readonly FraicheurSources $fraicheur, private readonly Horloge $horloge) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('fraicheur_sources', $this->sources(...)), new TwigFunction('bandeaux_sources', $this->bandeaux(...))];
    }

    /** @return list<FraicheurSourceVue> */
    public function sources(): array
    {
        $parCode = [];
        foreach ($this->fraicheur->parSource() as $source) {
            $parCode[$source->code] = $source;
        }

        return array_map(fn(string $cle): FraicheurSourceVue => $this->vue($cle, $this->laPlusRecente(self::AFFICHEES[$cle][1], $parCode)), array_keys(self::AFFICHEES));
    }

    /**
     * @param list<string>                  $codes
     * @param array<string, FraicheurSource> $parCode
     */
    private function laPlusRecente(array $codes, array $parCode): ?FraicheurSource
    {
        $retenue = null;
        foreach ($codes as $code) {
            $source = $parCode[$code] ?? null;
            if ($source instanceof FraicheurSource && (!$retenue instanceof FraicheurSource || $source->derniereLe > $retenue->derniereLe)) {
                $retenue = $source;
            }
        }

        return $retenue;
    }

    private function vue(string $cle, ?FraicheurSource $source): FraicheurSourceVue
    {
        $libelle = self::AFFICHEES[$cle][0];
        $derniere = $source?->derniereLe;
        $jours = $derniere instanceof \DateTimeImmutable ? intdiv(max(0, $this->horloge->maintenant()->getTimestamp() - $derniere->getTimestamp()), 86_400) : 0;

        return new FraicheurSourceVue($cle, $libelle, $derniere, $source->ancienne ?? false, $jours, $source->disponible ?? true, $source?->raison, $source->seuilHeuresOuvrees ?? 48);
    }

    /**
     * US-068 : les avertissements communs de la coque, un par cas (sources indisponibles avec leur dernière valeur ; sources sans aucune donnée).
     *
     * @return list<BandeauSourcesVue>
     */
    public function bandeaux(): array
    {
        $sources = $this->sources();

        return array_values(array_filter([
            BandeauSourcesVue::pourIndisponibles(array_values(array_filter($sources, static fn(FraicheurSourceVue $s): bool => $s->indisponible())), $sources),
            BandeauSourcesVue::pourSansDonnee(array_values(array_filter($sources, static fn(FraicheurSourceVue $s): bool => $s->aucuneDonnee()))),
        ]));
    }
}

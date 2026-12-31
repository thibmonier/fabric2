<?php

declare(strict_types=1);

// Story: US-043

namespace App\Integration\Infrastructure\Fixtures;

use App\Integration\Domain\Correspondance;
use App\Integration\Domain\CorrespondanceRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;

/**
 * Relie les identifiants Float fictifs de `fixtures/float/affectations.json` aux collaborateurs et projets du jeu fictif, comme un
 * administrateur le ferait à l'écran Correspondances. Chaque clé Float vise la clé Everwin du même objet, déjà reliée par l'import CSV.
 * `99999` n'est volontairement reliée à personne : l'import simulé garde ainsi une anomalie `identifiant_inconnu` à démontrer.
 * Rechargeable : une correspondance existante est mise à jour, jamais dupliquée.
 */
final class CorrespondancesFloatFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    /** @var array<string, array<int, string>> clé Float => clé Everwin, par type d'objet */
    private const array CLES = [
        'collaborateurs' => ['40001' => 'C001', '40002' => 'C002', '40003' => 'C003', '40004' => 'C004'],
        'projets' => ['70001' => 'P001', '70002' => 'P002', '70003' => 'P003', '70004' => 'P004'],
    ];

    private const string AUTEUR = 'jeu-fictif';

    public function __construct(
        private readonly SourceRepository $sources,
        private readonly CorrespondanceRepository $correspondances,
        private readonly Horloge $horloge,
        private readonly Connection $connexion,
    ) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        return [SourcesFixtures::class, JeuFictifFixtures::class];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        $float = $this->sources->parCode(Source::FLOAT_API) ?? throw new \LogicException('La source float_api est semée par migration.');
        $everwin = $this->sources->parCode('csv_everwin') ?? throw new \LogicException('La source csv_everwin est créée par SourcesFixtures.');
        foreach (self::CLES as $nomType => $cles) {
            $type = TypeObjet::from($nomType);
            foreach ($cles as $cleFloat => $cleEverwin) {
                $this->relier($float, $type, (string) $cleFloat, $this->idInterne($nomType, $everwin, $cleEverwin));
            }
        }
    }

    // Les tables collaborateur et projet portent la clé de leur source : l'import CSV d'Everwin les a posées.
    private function idInterne(string $table, Source $everwin, string $cle): string
    {
        $id = $this->connexion->fetchOne(
            \sprintf('SELECT id FROM %s WHERE source_id = :source AND cle_source = :cle', 'projets' === $table ? 'projet' : 'collaborateur'),
            ['source' => $everwin->id, 'cle' => $cle],
        );

        return \is_string($id) ? $id : throw new \LogicException(\sprintf('%s %s absent du jeu fictif.', $table, $cle));
    }

    private function relier(Source $float, TypeObjet $type, string $cle, string $idInterne): void
    {
        $maintenant = $this->horloge->maintenant();
        $existante = $this->correspondances->parCle($float, $type, $cle);
        if ($existante instanceof Correspondance) {
            $existante->relier($idInterne, self::AUTEUR, $maintenant);
            $this->correspondances->enregistrer($existante);

            return;
        }
        $this->correspondances->enregistrer(new Correspondance($this->correspondances->prochaineIdentite(), $float, $type, $cle, $idInterne, self::AUTEUR, $maintenant));
    }
}

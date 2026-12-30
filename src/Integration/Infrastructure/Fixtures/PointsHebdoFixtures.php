<?php

declare(strict_types=1);

// Story: US-018

namespace App\Integration\Infrastructure\Fixtures;

use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Uid\Uuid;

/**
 * Points hebdomadaires de démonstration, datés d'après l'horloge : l'accueil du directeur montre ainsi un projet critique analysé par son chef de projet
 * (décision à prendre), un projet à surveiller analysé, et des projets sans point. Les projets qui n'ont qu'un point de la semaine dernière passent
 * « point hebdomadaire manquant » à partir du jeudi. Rechargeable : un point n'est posé que s'il n'existe pas déjà pour ce projet et cette semaine.
 */
final class PointsHebdoFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    private const array AXES = ['delais', 'perimetre_qualite', 'budget', 'relation_client'];
    /** @var list<array{string, int, string, string, string}> projet, semaines en arrière, statut, synthèse, niveau des axes */
    private const array POINTS = [
        ['PRJ-003', 0, 'rouge', 'La recette usager dépasse le budget révisé : la reprise des données est plus longue que prévu. Deux options sont à l\'étude, à trancher.', 'rouge'],
        ['PRJ-008', 0, 'orange', 'Le reste à faire n\'a pas été actualisé depuis trois semaines ; il sera revu avec l\'équipe cette semaine.', 'orange'],
        ['PRJ-001', 0, 'vert', 'Rien à signaler : le projet suit son planning.', 'vert'],
        ['PRJ-004', 0, 'vert', 'Livraison du lot 2 conforme au planning.', 'vert'],
        ['PRJ-005', 1, 'vert', 'Recette en cours, sans écart.', 'vert'],
        ['PRJ-006', 1, 'vert', 'Préparation de la recette de jalon.', 'vert'],
        ['PRJ-003', 1, 'orange', 'Le consommé approche du budget révisé.', 'orange'],
    ];

    public function __construct(private readonly Connection $connexion, private readonly Horloge $horloge) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        return [JeuFictifFixtures::class];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        $maintenant = $this->horloge->maintenant();
        $lundi = $maintenant->setTimezone(new \DateTimeZone('Europe/Paris'))->modify('monday this week')->setTime(0, 0);
        foreach (self::POINTS as [$code, $semainesEnArriere, $statut, $synthese, $niveau]) {
            $projet = $this->connexion->fetchOne('SELECT id FROM projet WHERE code = :code', ['code' => $code]);
            $semaine = $lundi->modify(\sprintf('-%d weeks', $semainesEnArriere));
            if (!\is_string($projet) || false !== $this->connexion->fetchOne('SELECT 1 FROM point_hebdo WHERE projet_id = :p AND semaine = :s', ['p' => $projet, 's' => $semaine->format('Y-m-d')])) {
                continue;
            }
            $this->poser($projet, $semaine, $statut, $synthese, $niveau, $maintenant->modify(\sprintf('-%d weeks', $semainesEnArriere)));
        }
    }

    private function poser(string $projet, \DateTimeImmutable $semaine, string $statut, string $synthese, string $niveau, \DateTimeImmutable $saisiLe): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $projet,
            'semaine' => $semaine->format('Y-m-d'),
            'synthese' => $synthese,
            'statut_global' => $statut,
            'statut_affiche' => $statut,
            'saisi_par' => $this->connexion->fetchOne('SELECT chef_projet_code FROM projet WHERE id = :p', ['p' => $projet]),
            'saisi_le' => $saisiLe->format('Y-m-d H:i:sP'),
        ]);
        foreach (self::AXES as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => $niveau, 'tendance' => 'stable']);
        }
    }
}

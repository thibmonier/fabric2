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
 * Points hebdomadaires de démonstration, datés d'après l'horloge : l'accueil du directeur montre ainsi deux projets critiques analysés par leur chef de projet
 * (décision à prendre) et un critique sans analyse cette semaine, des projets à surveiller analysés, et des projets sous contrôle à jour. Les projets qui n'ont
 * qu'un point de la semaine dernière passent « point hebdomadaire manquant » à partir du jeudi ; ils sont déjà critiques ou à surveiller, le portrait ne change pas. Rechargeable : un point n'est posé que s'il n'existe pas déjà pour ce projet et cette semaine.
 */
final class PointsHebdoFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    private const array AXES = ['delais', 'perimetre_qualite', 'budget', 'relation_client'];
    /** @var list<array{string, int, string, string, string}> projet, semaines en arrière, statut, synthèse, niveau des axes */
    private const array POINTS = [
        // Cette semaine : un critique analysé avec ses options, un autre critique analysé, deux à surveiller, les projets sous contrôle à jour.
        ['PRJ-003', 0, 'rouge', 'La recette usager dépasse le budget révisé : la reprise des données est plus longue que prévu. Deux options sont à l\'étude, à trancher.', 'rouge'],
        ['PRJ-011', 0, 'rouge', 'Les demandes hors périmètre s\'accumulent depuis la conception : un avenant est à proposer au client, ou le surcoût sera absorbé.', 'rouge'],
        ['PRJ-002', 0, 'orange', 'La version bêta est tenue, mais la reprise des données consomme plus que prévu ; atterrissage à surveiller.', 'orange'],
        ['PRJ-005', 0, 'orange', 'La recette révèle des anomalies sur le parcours de réservation ; le reste à faire a été revu avec l\'équipe.', 'orange'],
        ['PRJ-001', 0, 'vert', 'Rien à signaler : le projet suit son planning.', 'vert'],
        ['PRJ-004', 0, 'vert', 'Livraison du lot 2 conforme au planning.', 'vert'],
        ['PRJ-006', 0, 'vert', 'Préparation de la recette de jalon, sans écart.', 'vert'],
        ['PRJ-007', 0, 'vert', 'La version 2.4 est prête ; recette prévue la semaine prochaine.', 'vert'],
        ['PRJ-010', 0, 'vert', 'Revue mensuelle préparée, aucun point bloquant.', 'vert'],
        ['PRJ-012', 0, 'vert', 'Campagne de tests : les parcours de paiement sont couverts.', 'vert'],
        // Semaine dernière : PRJ-008 (critique) et PRJ-009 (à surveiller) n'ont pas encore de point cette semaine.
        ['PRJ-008', 1, 'rouge', 'Le consommé approche du budget révisé ; le reste à faire doit être confirmé avec le client.', 'rouge'],
        ['PRJ-009', 1, 'orange', 'Le reste à faire n\'a pas été actualisé depuis trois semaines ; il sera revu avec l\'équipe cette semaine.', 'orange'],
        ['PRJ-012', 1, 'vert', 'La campagne de tests avance conformément au plan.', 'vert'],
        ['PRJ-003', 1, 'orange', 'Le consommé approche du budget révisé.', 'orange'],
        ['PRJ-002', 1, 'orange', 'La reprise des données est plus longue que prévu.', 'orange'],
        ['PRJ-005', 1, 'vert', 'Recette en cours, sans écart.', 'vert'],
        ['PRJ-011', 1, 'orange', 'Des demandes hors périmètre sont arrivées cette semaine.', 'orange'],
        ['PRJ-001', 1, 'vert', 'Rien à signaler.', 'vert'],
        ['PRJ-004', 1, 'vert', 'Conforme au planning.', 'vert'],
        ['PRJ-006', 1, 'vert', 'Préparation de la recette de jalon.', 'vert'],
        ['PRJ-007', 1, 'vert', 'Conforme au planning.', 'vert'],
        ['PRJ-010', 1, 'vert', 'Conforme au planning.', 'vert'],
        // Il y a deux semaines : de quoi lire une tendance.
        ['PRJ-003', 2, 'vert', 'Le projet suit son planning ; la reprise des données reste à confirmer.', 'vert'],
        ['PRJ-008', 2, 'orange', 'Le consommé progresse plus vite que prévu.', 'orange'],
        ['PRJ-011', 2, 'vert', 'Cadrage terminé, sans écart.', 'vert'],
        ['PRJ-002', 2, 'vert', 'Conforme au planning.', 'vert'],
        ['PRJ-005', 2, 'vert', 'Conforme au planning.', 'vert'],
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

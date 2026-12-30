<?php

declare(strict_types=1);

// Story: US-014, US-015

namespace App\Integration\Infrastructure\Fixtures;

use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Uid\Uuid;

/** Notes, décision, action échue et demandes d'arbitrage de démonstration sur PRJ-003 (critique) et PRJ-002 (à surveiller) (données fictives), pour montrer le fil et l'accueil du directeur. */
final class SuiviFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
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
        $projet = $this->connexion->fetchOne("SELECT id FROM projet WHERE code = 'PRJ-003'");
        $surveille = $this->connexion->fetchOne("SELECT id FROM projet WHERE code = 'PRJ-002'");
        if (!\is_string($projet) || !\is_string($surveille)) {
            return;
        }
        $maintenant = $this->horloge->maintenant();
        $jour = static fn(string $decalage): string => $maintenant->modify($decalage)->format('Y-m-d');
        foreach ([
            ['note', 'Constat : la reprise des données est plus longue que prévu, 14 jours ajoutés.', 'camille-cp', '-9 days', null, null],
            ['decision', 'Recette usager maintenue à la date prévue.', 'dominique-dp', '-7 days', null, null],
            ['action', 'Livrer le plan de reprise des données revu.', 'camille-cp', '-5 days', 'camille-cp', $jour('-1 day')],
            ['note', 'Arbitrage demandé au directeur : réduire le périmètre de recette ou accepter 40 jours de plus.', 'camille-cp', '-2 days', null, null],
        ] as [$type, $contenu, $auteur, $decalage, $responsable, $echeance]) {
            $this->connexion->insert('note', ['id' => Uuid::v7()->toRfc4122(), 'projet_id' => $projet, 'type' => $type, 'contenu' => $contenu, 'auteur' => $auteur, 'cree_le' => $maintenant->modify($decalage)->format('Y-m-d H:i:sP'), 'responsable' => $responsable, 'echeance' => $echeance]);
        }
        $this->arbitrage($projet, 'Faut-il réduire le périmètre de la recette usager ou accepter 40 jours de plus ?', ['Réduire la recette aux parcours prioritaires, sans jour de plus.', 'Conserver la recette complète, 40 jours de plus.'], $jour('+14 days'));
        $this->arbitrage($surveille, 'Décaler la version bêta d\'une semaine ?', ['Décaler d\'une semaine.', 'Maintenir la date.'], $jour('+10 days'));
    }

    /** @param list<string> $options */
    private function arbitrage(string $projet, string $cause, array $options, string $echeance): void
    {
        $this->connexion->insert('arbitrage', ['id' => Uuid::v7()->toRfc4122(), 'projet_id' => $projet, 'cause' => $cause, 'options' => json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'echeance' => $echeance, 'statut' => 'ouverte', 'demande_par' => 'camille-cp', 'demande_le' => $this->horloge->maintenant()->modify('-5 days')->format('Y-m-d H:i:sP')]);
    }
}

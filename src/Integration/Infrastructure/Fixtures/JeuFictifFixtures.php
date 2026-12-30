<?php

declare(strict_types=1);

// Story: US-008, US-009, US-010, US-013

namespace App\Integration\Infrastructure\Fixtures;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Uid\Uuid;

/**
 * Jeu fictif de démonstration : importe fixtures/csv (même chemin qu'un import réel, donc mêmes contrôles) puis saisit quelques restes à faire
 * pour que la fiche d'un projet montre un atterrissage et des marges. Rechargeable : l'import est un upsert et les restes à faire ne sont
 * saisis qu'une fois (l'historique est en ajout seul).
 * Les affectations (US-010) couvrent les huit semaines à partir du lundi 28/12/2026 (PRJ-003 en équipe, PRJ-005 avec un trou en semaines 5 et 6) : à dates fixes,
 * elles sortent de la fenêtre avec le temps, l'écran dit alors « Aucune affectation ».
 * Les échéances (US-009) sont à dates fixes : en décembre 2026, PRJ-002 a une échéance non facturée à surveiller, PRJ-003 une critique ; elles ne
 * font que s'aggraver avec le temps (seuils de 5 et 15 jours), ce qui reste une démonstration valable de l'alerte.
 * Les jalons (US-013) sont à dates fixes, au 5 février 2027 : un par projet suivi, pour que le point hebdomadaire propose la confiance dans le jalon.
 * Le jeu contient volontairement un projet dont le consommé porte sur 2 personnes (PRJ-002), un sur 6 (PRJ-003) et des projets en régie sans montant.
 */
final class JeuFictifFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    private const array FICHIERS = [
        '01-clients' => TypeObjet::Clients,
        '02-collaborateurs' => TypeObjet::Collaborateurs,
        '03-projets' => TypeObjet::Projets,
        '04-lots' => TypeObjet::Lots,
        '05-temps' => TypeObjet::Temps,
        '06-couts-profil' => TypeObjet::CoutsProfil,
        '07-echeances' => TypeObjet::Echeances,
        '08-affectations' => TypeObjet::Affectations,
        '09-absences' => TypeObjet::Absences,
    ];
    private const array PROJETS_AVEC_RESTE_A_FAIRE = ['PRJ-002', 'PRJ-003', 'PRJ-005', 'PRJ-006', 'PRJ-008'];

    public function __construct(
        private readonly ImporterLotHandler $importer,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
        private readonly Connection $connexion,
        private readonly string $dossier,
    ) {}

    /** @return list<class-string> */
    public function getDependencies(): array
    {
        return [SourcesFixtures::class];
    }

    /** @return list<string> */
    public static function getGroups(): array
    {
        return ['jeu-fictif'];
    }

    public function load(ObjectManager $manager): void
    {
        $source = $this->sources->parCode('csv_everwin') ?? throw new \LogicException('La source csv_everwin est créée par SourcesFixtures.');
        foreach (self::FICHIERS as $nom => $type) {
            $import = Import::recevoir($this->imports->prochaineIdentite(), $source, $type, $this->horloge->maintenant());
            $this->imports->enregistrer($import);
            // Copie temporaire : le traitement supprime le fichier déposé, jamais celui du dépôt.
            ($this->importer)(new ImporterLot($import->id, $this->stockage->conserver($this->copier($nom))));
        }
        $this->saisirQuelquesRestesAFaire();
        $this->poserQuelquesJalons();
    }

    private function copier(string $nom): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'jeu') ?: throw new \RuntimeException('Fichier temporaire impossible.');
        copy($this->dossier . '/' . $nom . '.csv', $chemin);

        return $chemin;
    }

    /** Un tiers du budget de chaque lot, saisi par le chef de projet du projet ; une seule fois. */
    private function saisirQuelquesRestesAFaire(): void
    {
        if (0 !== $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire')) {
            return;
        }
        $lots = $this->connexion->fetchAllAssociative(
            'SELECT l.id, ROUND(l.budget_jours / 3, 2) AS jours, p.chef_projet_code, p.code FROM lot l JOIN projet p ON p.id = l.projet_id WHERE p.code IN (:codes) AND l.budget_jours IS NOT NULL',
            ['codes' => self::PROJETS_AVEC_RESTE_A_FAIRE],
            ['codes' => \Doctrine\DBAL\ArrayParameterType::STRING],
        );
        foreach ($lots as $lot) {
            $this->connexion->insert('reste_a_faire', [
                'id' => Uuid::v7()->toRfc4122(),
                'lot_id' => $lot['id'],
                'jours' => $lot['jours'],
                'commentaire' => 'Reste à faire de démonstration',
                'saisi_par' => $lot['chef_projet_code'],
                // PRJ-008 : saisie ancienne de 20 jours, donc « reste à faire non actualisé » (à surveiller, seuils 14 et 28 jours) pour la démonstration (US-018).
                'saisi_le' => $this->horloge->maintenant()->modify('PRJ-008' === $lot['code'] ? '-20 days' : 'now')->format('Y-m-d H:i:sP'),
            ]);
        }
    }

    /** Un prochain jalon par projet suivi ; une seule fois. */
    private function poserQuelquesJalons(): void
    {
        if (0 !== $this->connexion->fetchOne('SELECT COUNT(*) FROM jalon')) {
            return;
        }
        $projets = $this->connexion->fetchFirstColumn(
            'SELECT id FROM projet WHERE code IN (:codes)',
            ['codes' => self::PROJETS_AVEC_RESTE_A_FAIRE],
            ['codes' => \Doctrine\DBAL\ArrayParameterType::STRING],
        );
        foreach ($projets as $projet) {
            $this->connexion->insert('jalon', [
                'id' => Uuid::v7()->toRfc4122(),
                'projet_id' => $projet,
                'libelle' => 'Recette usager',
                'date_prevue' => '2027-02-05',
            ]);
        }
    }
}

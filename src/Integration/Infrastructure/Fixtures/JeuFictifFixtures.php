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

/**
 * Jeu fictif de démonstration : importe fixtures/csv (même chemin qu'un import réel, donc mêmes contrôles) après avoir résolu les dates relatives
 * des gabarits (GabaritDates), puis saisit l'historique des restes à faire et les prochains jalons. Rechargeable : l'import est un upsert et les
 * restes à faire et jalons ne sont posés qu'une fois (l'historique est en ajout seul).
 * Toutes les dates sont relatives à la semaine de chargement : temps sur les dix semaines passées, affectations et absences sur les huit à venir,
 * échéances (dont deux en retard, PRJ-002 à surveiller et PRJ-003 critique) et jalons à venir. La démonstration reste vraie quel que soit le jour.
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

    public function __construct(
        private readonly ImporterLotHandler $importer,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
        private readonly Connection $connexion,
        private readonly HistoriqueResteAFaire $restesAFaire,
        private readonly JalonsDemo $jalons,
        private readonly BesoinsDemo $besoins,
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
        0 === $this->connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire') && $this->restesAFaire->saisir($this->horloge->maintenant());
        0 === $this->connexion->fetchOne('SELECT COUNT(*) FROM jalon') && $this->jalons->poser($this->horloge->maintenant());
        0 === $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin') && $this->besoins->poser($this->horloge->maintenant());
    }

    private function copier(string $nom): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'jeu') ?: throw new \RuntimeException('Fichier temporaire impossible.');
        $gabarit = file_get_contents($this->dossier . '/' . $nom . '.csv') ?: throw new \RuntimeException(\sprintf('Gabarit %s illisible.', $nom));
        file_put_contents($chemin, GabaritDates::resoudre($gabarit, $this->horloge->maintenant()));

        return $chemin;
    }
}

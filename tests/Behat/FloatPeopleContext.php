<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use App\Integration\Domain\Source;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\DomCrawler\Field\FileFormField;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

// Étapes de US-067 : l'export « people » de Float déposé sur l'écran Imports (fixtures fictives, jamais d'export réel).
final class FloatPeopleContext implements Context
{
    private const string DOSSIER = __DIR__ . '/../../fixtures/float-people/';

    /** @var list<ImporterLot> les messages pris dans la file au dernier dépôt (le noyau est redémarré au suivi de la redirection) */
    private array $messages = [];

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly EcritureDonnees $ecriture,
        private readonly SourceRepository $sources,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Given('sur l\'import CSV Float, le référentiel fictif est chargé')]
    public function leReferentielEstCharge(): void
    {
        // La base de test est vidée entre les scénarios : la source que la migration sème est recréée.
        $source = $this->sources->parCode(Source::FLOAT_PEOPLE);
        if (null === $source) {
            $source = new Source(Uuid::v7()->toRfc4122(), Source::FLOAT_PEOPLE, 'Float (export CSV)');
            $this->entityManager->persist($source);
            $this->entityManager->flush();
        }
        $this->ecriture->appliquer($source, TypeObjet::Clients, [
            new LigneImport(2, ['cle_source' => 'Atelier Lumière Démo', 'nom' => 'Atelier Lumière Démo']),
            new LigneImport(3, ['cle_source' => 'Brume Démo', 'nom' => 'Brume Démo']),
        ]);
        $this->ecriture->appliquer($source, TypeObjet::Collaborateurs, array_map(
            static fn(int $i, string $nom): LigneImport => new LigneImport($i + 2, ['cle_source' => $nom, 'code' => 'C00' . $i, 'nom_affiche' => $nom, 'facturable' => 'oui', 'capacite_hebdo_jours' => '5', 'profil' => 'dev']),
            [1, 2, 3],
            ['Ambre Quenelle', 'Basile Tournesol', 'Capucine Ravioli'],
        ));
        $this->ecriture->appliquer($source, TypeObjet::Projets, [
            $this->projet(2, 'Atelier Lumière Démo', 'Refonte Portail', 'P001'),
            $this->projet(3, 'Brume Démo', 'Migration Nuage', 'P002'),
        ]);
    }

    #[When('sur l\'import CSV Float, je dépose l\'export :fichier')]
    #[When('sur l\'import CSV Float, je dépose de nouveau l\'export :fichier')]
    public function jeDepose(string $fichier): void
    {
        $this->navigateur->appeler('GET', '/imports');
        $formulaire = $this->navigateur->client()->getCrawler()->filter('[data-float-csv]')->selectButton('Déposer l’export')->form();
        $champ = $formulaire->get('fichier');
        \assert($champ instanceof FileFormField);
        $champ->upload(self::DOSSIER . $fichier);
        $this->navigateur->client()->submit($formulaire);
        $this->messages = $this->messagesEnFile();
        if (303 === $this->navigateur->reponse()->getStatusCode()) {
            $this->navigateur->appeler('GET', '/imports');
        }
    }

    #[When('sur l\'import CSV Float, le worker traite les deux imports')]
    public function leWorkerTraite(): void
    {
        $this->navigateur->appeler('GET', '/imports');
        $handler = $this->navigateur->client()->getContainer()->get(ImporterLotHandler::class);
        \assert($handler instanceof ImporterLotHandler);
        foreach ($this->messages as $message) {
            $handler($message);
        }
        $this->messages = [];
        $this->navigateur->appeler('GET', '/imports');
    }

    #[Then('sur l\'import CSV Float, le résumé indique l\'organisation :valeur')]
    public function lOrganisation(string $valeur): void
    {
        $this->verifierLigne('organisation', $valeur);
    }

    #[Then('sur l\'import CSV Float, le résumé indique la date d\'export :valeur')]
    public function laDate(string $valeur): void
    {
        $this->verifierLigne('date-export', $valeur);
    }

    #[Then('sur l\'import CSV Float, le résumé indique la période :valeur')]
    public function laPeriode(string $valeur): void
    {
        $this->verifierLigne('periode', $valeur);
    }

    #[Then('sur l\'import CSV Float, le résumé compte :personnes personnes, :affectations affectations et :absences absences')]
    public function lesCompteurs(int $personnes, int $affectations, int $absences): void
    {
        $this->verifierLigne('personnes', (string) $personnes);
        $this->verifierLigne('affectations', \sprintf('%d lignes', $affectations));
        $this->verifierLigne('absences', \sprintf('%d lignes · sans motif', $absences));
    }

    #[Then('sur l\'import CSV Float, :nombre imports sont en attente, affectations puis absences')]
    public function desImportsEnAttente(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->messages), 'Messages en file.');
        $types = array_map(fn(ImporterLot $m): mixed => $this->connexion->fetchOne('SELECT type_objet FROM import WHERE id = :id', ['id' => $m->importId]), $this->messages);
        Verifier::egal(['affectations', 'absences'], $types, 'Types des imports, dans l\'ordre de la file.');
    }

    #[Then('sur l\'import CSV Float, :affectations affectations et :absences absences sont enregistrées')]
    #[Then('sur l\'import CSV Float, :affectations affectations et :absences absence sont enregistrées')]
    public function lesEcritures(int $affectations, int $absences): void
    {
        Verifier::egal($affectations, $this->connexion->fetchOne('SELECT COUNT(*) FROM affectation'), 'Affectations écrites.');
        Verifier::egal($absences, $this->connexion->fetchOne('SELECT COUNT(*) FROM absence'), 'Absences écrites.');
    }

    #[Then('sur l\'import CSV Float, le résumé indique que les deux imports sont appliqués')]
    public function lesDeuxAppliques(): void
    {
        Verifier::egal(['applique', 'applique'], $this->connexion->fetchFirstColumn('SELECT statut FROM import ORDER BY type_objet'), 'Statuts en base.');
        Verifier::vrai(str_contains($this->carte()->filter('[data-statut-float-csv]')->text(), 'Appliqué'), 'La carte annonce « Appliqué ».');
    }

    #[Then('sur l\'import CSV Float, aucun motif ni note d\'absence n\'est affiché')]
    public function aucunMotif(): void
    {
        Verifier::vrai(!str_contains($this->carte()->text(), 'privé') && !str_contains($this->carte()->text(), 'Rendez-vous'), 'Les notes d\'absence ne sont pas affichées.');
    }

    #[Then('sur l\'import CSV Float, le résumé signale :nombre total planifié incohérent')]
    public function totalIncoherent(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->carte()->filter('[data-controle-charge]')), 'Écarts de charge signalés.');
    }

    #[Then('sur l\'import CSV Float, le résumé signale :nombre personne ou projet à rattacher avec un lien vers Correspondances')]
    public function aRattacher(int $nombre): void
    {
        $anomalies = $this->carte()->filter('[data-ligne="anomalies"]');
        Verifier::vrai(str_contains($anomalies->text(), \sprintf('%d à rattacher', $nombre)), 'Anomalies à rattacher : ' . $anomalies->text());
        Verifier::egal(1, \count($anomalies->filter('a[href="/correspondances"]')), 'Lien vers Correspondances.');
    }

    #[Then('sur l\'import CSV Float, l\'écran annonce un rejeu sans changement')]
    public function unRejeu(): void
    {
        Verifier::vrai(str_contains($this->carte()->filter('[data-rejeu]')->text(), 'Rejeu sans changement'), 'La carte annonce le rejeu.');
    }

    #[Then('sur l\'import CSV Float, aucun import n\'est en attente')]
    public function aucunEnAttente(): void
    {
        Verifier::egal(0, \count($this->messages), 'Messages en file.');
    }

    #[Then('sur l\'import CSV Float, le dépôt est refusé avec le statut :statut')]
    public function refuse(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut du dépôt.');
    }

    #[Then('sur l\'import CSV Float, le refus annonce :texte')]
    public function refusAnnonce(string $texte): void
    {
        Verifier::vrai(str_contains($this->carte()->filter('[data-refus-float-csv]')->text(), $texte), 'Le refus annonce « ' . $texte . ' ».');
    }

    #[Then('sur l\'import CSV Float, le refus nomme la ligne :ligne sans la reproduire')]
    public function refusNommeLaLigne(int $ligne): void
    {
        $texte = $this->carte()->filter('[data-refus-float-csv]')->text();
        Verifier::vrai(str_contains($texte, 'Ligne ' . $ligne), 'Le refus nomme la ligne ' . $ligne . '.');
        Verifier::vrai(!str_contains($texte, 'Ambre') && !str_contains($texte, 'huit heures'), 'Le contenu de la ligne n\'est pas reproduit.');
    }

    #[Then('sur l\'import CSV Float, aucun import n\'est enregistré')]
    public function aucunImport(): void
    {
        Verifier::egal(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM import'), 'Imports en base.');
    }

    private function verifierLigne(string $ligne, string $attendu): void
    {
        $cellule = $this->carte()->filter(\sprintf('[data-ligne="%s"] dd', $ligne));
        Verifier::egal(1, \count($cellule), 'Ligne « ' . $ligne . ' » du résumé.');
        Verifier::vrai(str_contains(Verifier::texte($cellule->text()), $attendu), \sprintf('« %s » contient « %s » (lu : %s).', $ligne, $attendu, $cellule->text()));
    }

    private function carte(): Crawler
    {
        return $this->navigateur->client()->getCrawler()->filter('[data-float-csv]');
    }

    /** @return list<ImporterLot> */
    private function messagesEnFile(): array
    {
        $transport = $this->navigateur->client()->getContainer()->get('test.messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);

        return array_values(array_map(static fn($enveloppe): ImporterLot => $enveloppe->getMessage() instanceof ImporterLot ? $enveloppe->getMessage() : throw new \LogicException('ImporterLot attendu.'), $transport->getSent()));
    }

    private function projet(int $ligne, string $client, string $nom, string $code): LigneImport
    {
        return new LigneImport($ligne, [
            'cle_source' => $client . ' / ' . $nom, 'code' => $code, 'nom' => $nom, 'client' => $client, 'type' => 'forfait', 'chef_projet' => 'camille-cp',
            'montant_contrat' => '1000', 'debut' => '2026-01-05', 'fin_prevue' => '', 'cout_prevu' => '', 'achats' => '',
        ]);
    }
}

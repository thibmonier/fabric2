<?php

declare(strict_types=1);

// Story: US-016, US-017, US-054

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Parameter;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response;
use App\Projet\Application\Alertes\AlerteExpliquee;
use App\Projet\Domain\EtatReport;

/** Alertes ouvertes du périmètre de la personne connectée (les plus graves d'abord, puis les plus anciennes) et détail d'une alerte. Mêmes handlers et mêmes droits que les écrans. */
#[ApiResource(
    uriTemplate: '/alertes',
    shortName: 'Alerte',
    operations: [
        new GetCollection(
            provider: AlerteProvider::class,
            paginationEnabled: false,
            openapi: new Operation(
                summary: 'Alertes ouvertes de mes projets, classées par gravité puis par ancienneté (non accusées avant accusées), chacune avec sa règle, sa valeur, son seuil et l\'action proposée',
                description: 'Les alertes dont le report court encore sont masquées pour le chef de projet (`reportees=1` les liste) ; le directeur voit tout.',
                parameters: [new Parameter('reportees', 'query', 'Mettre à 1 pour ne lister que les alertes reportées (onglet « Reportées »), celles qui reviennent le plus tôt d\'abord.', false, schema: ['type' => 'string', 'enum' => ['1']])],
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457 (application/problem+json).'),
                    '403' => new Response('Profil sans accès à la liste des alertes (administrateur : il lit les projets, pas le pilotage) : problème RFC 9457.'),
                ],
            ),
        ),
        new Get(
            uriTemplate: '/alertes/{id}',
            // « controle » est la route littérale de l'état du contrôle (ControleAlertesApi), pas un identifiant d'alerte.
            requirements: ['id' => '(?!controle$)[^/]+'],
            provider: AlerteProvider::class,
            openapi: new Operation(
                summary: 'Une alerte, ouverte ou close, expliquée',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '404' => new Response('Alerte inconnue ou d\'un projet hors du périmètre de la personne connectée (même réponse, pour ne pas révéler son existence) : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/alertes/{id}/accuse-reception',
            read: false,
            deserialize: false,
            validate: false,
            processor: AccuserAlerteProcessor::class,
            status: 200,
            openapi: new Operation(
                summary: 'Accuse réception d\'une alerte : elle reste dans la liste et dans le compte, marquée accusée (idempotent, le premier accusé est conservé)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Alerte visible mais non modifiable par la personne connectée (le directeur, l\'administrateur) : problème RFC 9457, rien n\'est écrit.'),
                    '404' => new Response('Alerte inconnue, close ou d\'un projet hors du périmètre (autre chef de projet) : problème RFC 9457.'),
                ],
            ),
        ),
        new Post(
            uriTemplate: '/alertes/{id}/report',
            read: false,
            deserialize: false,
            validate: false,
            processor: ReporterAlerteProcessor::class,
            status: 200,
            openapi: new Operation(
                summary: 'Reporte une alerte jusqu\'à une date (de demain à 30 jours) : elle disparaît de la liste et de l\'accueil, revient à la date ou dès que son niveau dépasse celui du jour du report',
                requestBody: new RequestBody(content: new \ArrayObject(['application/json' => ['schema' => [
                    'type' => 'object',
                    'required' => ['jusquAu'],
                    'properties' => ['jusquAu' => ['type' => 'string', 'format' => 'date', 'example' => '2027-01-12', 'description' => 'Jour de retour (Europe/Paris), entre demain et dans 30 jours.']],
                ]]])),
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Alerte visible mais non modifiable par la personne connectée (le directeur) : problème RFC 9457, rien n\'est écrit.'),
                    '404' => new Response('Alerte inconnue, close ou d\'un projet hors du périmètre (autre chef de projet) : problème RFC 9457.'),
                    '415' => new Response('Content-Type application/json exigé : problème RFC 9457.'),
                    '422' => new Response('Date absente, illisible, passée, du jour ou à plus de 30 jours : problème RFC 9457 qui désigne le champ `jusquAu`.'),
                ],
            ),
        ),
        new Delete(
            uriTemplate: '/alertes/{id}/report',
            read: false,
            deserialize: false,
            validate: false,
            processor: LeverReportProcessor::class,
            status: 204,
            openapi: new Operation(
                summary: 'Lève le report d\'une alerte : elle revient dans la liste (l\'accusé est conservé)',
                responses: [
                    '401' => new Response('Aucune session : problème RFC 9457.'),
                    '403' => new Response('Alerte visible mais non modifiable par la personne connectée (le directeur) : problème RFC 9457.'),
                    '404' => new Response('Alerte inconnue, close ou d\'un projet hors du périmètre (autre chef de projet) : problème RFC 9457.'),
                ],
            ),
        ),
    ],
)]
final readonly class AlerteApi
{
    /**
     * @param string                                $niveau `rouge` (critique) ou `orange` (à surveiller)
     * @param ?string                               $valeur valeur constatée, décimale en texte avec un point (jours ou % selon `unite`)
     * @param array{code: string, libelle: string} $action action proposée ; `code` : reste_a_faire, echeancier, point_hebdo ou projet
     * @param ?array{par: string, le: string}       $accusee accusé de réception (code de l'auteur et instant) ; l'alerte reste visible et comptée
     * @param ?string                               $reporteeJusquAu jour de retour du report (AAAA-MM-JJ), nul si l'alerte n'a jamais été reportée
     * @param ?string                               $etatReport `actif` (masquée), `echu` (revenue à la date dite) ou `aggrave` (report levé par une aggravation) ; nul sans report
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $projetId,
        public string $projetNom,
        public string $client,
        public string $regle,
        public string $regleLibelle,
        public string $description,
        public string $niveau,
        public string $niveauLibelle,
        public ?string $valeur,
        public ?string $seuil,
        public ?string $unite,
        public string $valeurTexte,
        public string $seuilTexte,
        public ?string $detail,
        public string $effet,
        public array $action,
        public string $ouverteLe,
        public ?string $closeLe,
        public ?array $accusee = null,
        public ?string $reporteeJusquAu = null,
        public ?string $etatReport = null,
        public bool $aggravee = false,
    ) {}

    public static function depuis(AlerteExpliquee $e): self
    {
        $a = $e->alerte;
        $x = $e->explication;

        return new self(
            $a->id,
            $a->projetId,
            $a->projetNom,
            $a->client,
            $a->regle,
            $x->regle,
            $x->description,
            $a->niveau->value,
            $a->niveau->libelle(),
            $a->valeur,
            $a->seuil,
            $a->unite,
            $x->valeur,
            $x->seuil,
            $a->detail,
            $x->effet,
            ['code' => $x->action, 'libelle' => $x->actionLibelle],
            $a->ouverteLe->format(\DATE_ATOM),
            $a->closeLe?->format(\DATE_ATOM),
            null === $a->accuse ? null : ['par' => $a->accuse->par, 'le' => $a->accuse->le->setTimezone(new \DateTimeZone('Europe/Paris'))->format(\DATE_ATOM)],
            $a->report?->jusquAu->format('Y-m-d'),
            $e->etatReport?->value,
            EtatReport::Aggrave === $e->etatReport,
        );
    }
}

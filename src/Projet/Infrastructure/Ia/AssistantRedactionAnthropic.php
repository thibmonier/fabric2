<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Messages\TextBlock;
use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Messages API d'Anthropic par le SDK officiel. La clé n'est lue qu'en environnement (ANTHROPIC_API_KEY, par la fabrique),
 * jamais journalisée ; les erreurs du SDK sont converties sans leur message (il peut citer la requête).
 */
final readonly class AssistantRedactionAnthropic implements AssistantRedaction, AssistantPreparation
{
    private const int MAX_TOKENS = 1024;
    private const float DELAI_SECONDES = 20.0;

    private Client $client;

    /** @param ClientInterface|null $transporteur remplace le client HTTP découvert (tests) : le SDK refuse alors `timeout`, la limite de durée est celle du transporteur */
    public function __construct(#[\SensitiveParameter] string $cle, private string $modele, ?ClientInterface $transporteur = null, private LoggerInterface $journal = new NullLogger())
    {
        // Aucune nouvelle tentative : un appel facturé et compté par ligne du journal (plafond de 20 par jour).
        $options = ['maxRetries' => 0];
        null === $transporteur ? $options['timeout'] = self::DELAI_SECONDES : $options['transporter'] = $transporteur;
        $this->client = new Client(apiKey: $cle, requestOptions: $options);
    }

    public function proposer(ConsigneSynthese $consigne): string
    {
        return $this->demander(ConsigneSynthese::INSTRUCTION, $consigne->donnees);
    }

    public function preparer(ConsignePreparationPoint $consigne): string
    {
        return $this->demander(ConsignePreparationPoint::INSTRUCTION, $consigne->donnees);
    }

    public function simulation(): bool
    {
        return false;
    }

    private function demander(string $instruction, string $donnees): string
    {
        try {
            $message = $this->client->messages->create(
                maxTokens: self::MAX_TOKENS,
                messages: [['role' => 'user', 'content' => $donnees]],
                model: $this->modele,
                system: $instruction,
            );
        } catch (AnthropicException|ClientExceptionInterface $erreur) {
            // Seulement la classe et le statut HTTP : le message du SDK peut citer la requête (texte envoyé) ou la clé.
            $this->journal->error('Appel Anthropic échoué : {classe}, statut HTTP {statut}.', ['classe' => $erreur::class, 'statut' => self::statut($erreur)]);

            throw new FournisseurIndisponible('Le fournisseur d\'IA est indisponible ou a refusé la demande.');
        }
        foreach ($message->content as $bloc) {
            if ($bloc instanceof TextBlock && '' !== trim($bloc->text)) {
                return trim($bloc->text);
            }
        }

        throw new FournisseurIndisponible('Le fournisseur d\'IA n\'a rendu aucun texte.');
    }

    private static function statut(\Throwable $erreur): string
    {
        return $erreur instanceof APIStatusException ? (string) ($erreur->status ?? 'aucun') : 'aucun';
    }
}

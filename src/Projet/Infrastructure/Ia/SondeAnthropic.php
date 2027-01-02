<?php

declare(strict_types=1);

// Story: US-043, US-052

namespace App\Projet\Infrastructure\Ia;

use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\ErrorType;
use App\Shared\Domain\EtatSonde;
use App\Shared\Domain\ResultatSonde;
use App\Shared\Domain\SondeConnecteur;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Un seul appel `messages` de 8 jetons au plus sur un texte fictif (ADR-011) : quelques centimes au plus, aucune donnée réelle.
 * Ni la clé, ni le message d'erreur du SDK (il peut citer la requête), ni la réponse ne sont repris dans le résultat.
 */
final readonly class SondeAnthropic implements SondeConnecteur
{
    private const int MAX_TOKENS = 8;
    private const float DELAI_SECONDES = 20.0;

    public function __construct(
        #[Autowire('%env(string:default::ANTHROPIC_API_KEY)%')]
        #[\SensitiveParameter]
        private string $cle,
        #[Autowire('%env(IA_MODELE)%')]
        private string $modele,
        private ?ClientInterface $transporteur = null,
    ) {}

    public function nom(): string
    {
        return 'Anthropic';
    }

    public function sonder(): ResultatSonde
    {
        if ('' === trim($this->cle)) {
            return new ResultatSonde(EtatSonde::NonConfigure, null, 0);
        }

        $debut = hrtime(true);
        try {
            $this->client()->messages->create(maxTokens: self::MAX_TOKENS, messages: [['role' => 'user', 'content' => 'Réponds seulement : OK.']], model: $this->modele);
        } catch (APIStatusException $erreur) {
            return new ResultatSonde(self::classer($erreur), $erreur->status, self::duree($debut));
        } catch (AnthropicException|ClientExceptionInterface) {
            return new ResultatSonde(EtatSonde::Injoignable, null, self::duree($debut));
        }

        return new ResultatSonde(EtatSonde::Joignable, null, self::duree($debut));
    }

    /**
     * Le type structuré `billing_error` suffit ; l'API renvoie pourtant aussi le solde trop bas en 400 `invalid_request_error` (constaté sur demo
     * le 01/01/2027), seulement reconnaissable à son message. Le message est lu en mémoire pour classer, jamais repris dans le résultat.
     */
    private static function classer(APIStatusException $erreur): EtatSonde
    {
        if (ErrorType::BILLING_ERROR->value === $erreur->getType() || (400 === $erreur->status && str_contains(strtolower($erreur->getMessage()), 'credit balance'))) {
            return EtatSonde::RefuseFacturation;
        }

        return \in_array($erreur->status, [401, 403], true) ? EtatSonde::Refuse : EtatSonde::Injoignable;
    }

    private function client(): Client
    {
        $options = ['maxRetries' => 0];
        null === $this->transporteur ? $options['timeout'] = self::DELAI_SECONDES : $options['transporter'] = $this->transporteur;

        return new Client(apiKey: trim($this->cle), requestOptions: $options);
    }

    private static function duree(int|float $debut): int
    {
        return (int) ((hrtime(true) - $debut) / 1_000_000);
    }
}

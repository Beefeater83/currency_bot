<?php

namespace App\Service;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TelegramApiService
{
    public function __construct(
        private HttpClientInterface $httpClient,

        #[Autowire('%env(TELEGRAM_BOT_TOKEN)%')]
        private string $botToken,
    ) {
    }

    public function call(string $method, array $parameters = []): array
    {
        $response = $this->httpClient->request(
            'POST',
            sprintf(
                'https://api.telegram.org/bot%s/%s',
                $this->botToken,
                $method
            ),
            [
                'json' => $parameters,
                'timeout' => 15
            ]
        );

        $result = $response->toArray(false);

        if (!($result['ok'] ?? false)) {
            throw new RuntimeException(
                $result['description'] ?? 'Telegram API request failed.'
            );
        }

        return $result;
    }
}

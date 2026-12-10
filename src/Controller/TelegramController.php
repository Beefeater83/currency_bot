<?php

namespace App\Controller;

use App\Service\TelegramBotService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class TelegramController
{
    public function __construct(
        #[Autowire('%env(TELEGRAM_WEBHOOK_SECRET)%')]
        private string $webhookSecret
    ) {
    }

    #[Route(
        '/telegram/webhook',
        name: 'telegram_webhook',
        methods: ['POST']
    )]
    public function webhook(
        Request $request,
        TelegramBotService $telegramBotService
    ): JsonResponse {

        $secret = $request->headers->get(
            'X-Telegram-Bot-Api-Secret-Token',
            ''
        );

        if (!hash_equals($this->webhookSecret, $secret)) {
            return new JsonResponse(
                ['error' => 'Unauthorized'],
                JsonResponse::HTTP_FORBIDDEN
            );
        }

        $data = $request->toArray();

        $telegramBotService->handleUpdate($data);

        return new JsonResponse(['ok' => true]);
    }
}

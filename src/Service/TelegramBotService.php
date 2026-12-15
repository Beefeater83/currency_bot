<?php

namespace App\Service;

class TelegramBotService
{
    public function __construct(
        private TelegramApiService $telegramApi
    ) {
    }

    public function handleUpdate(array $data): void
    {
        $chatId = $data['message']['chat']['id'] ?? null;

        if (!$chatId) {
            return;
        }

        $text = trim($data['message']['text'] ?? '');

        if ($text === '/start') {
            $this->telegramApi->call('sendMessage', [
                'chat_id' => $chatId,
                'text' => 'Тут Сережа достает официальные курсы валют НБУ.',
                'reply_markup' => [
                    'inline_keyboard' => [[
                        [
                            'text' => '💱 Открыть приложение',
                            'web_app' => [
                                'url' => 'https://bot1.diakonov-it.com.ua/app'
                            ]
                        ]
                    ]]
                ]
            ]);
        }
    }
}

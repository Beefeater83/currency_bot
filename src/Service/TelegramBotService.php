<?php

namespace App\Service;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class TelegramBotService
{
    public function __construct(
        private TelegramApiService $telegramApi,
        #[Autowire(service: 'cache.app')]
        private CacheItemPoolInterface $cache
    ) {
    }

    public function handleUpdate(array $data): void
    {
        $chatId = $data['message']['chat']['id']
            ?? $data['callback_query']['message']['chat']['id']
            ?? null;

        if (!$chatId) {
            return;
        }

        $key = 'telegram_' . $chatId;

        if (isset($data['message'])) {
            $text = trim($data['message']['text'] ?? '');

            if ($text === '/start') {
                $this->cache->deleteItem($key);

                $this->telegramApi->call('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => 'Тут Сережа достает официальные курсы валют НБУ.',
                    'reply_markup' => [
                        'inline_keyboard' => [[
                            [
                                'text' => '💱 Курсы валют',
                                'web_app' => [
                                    'url' => 'https://bot1.diakonov-it.com.ua/app'
                                ]
                            ]
                        ]]
                    ]
                ]);

                return;
            }

            $item = $this->cache->getItem($key);

            if ($item->isHit()) {
                $this->cache->deleteItem($key);

                $this->telegramApi->call('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "Приятно познакомиться, {$text}! 👋"
                ]);
            }

            return;
        }

        if (isset($data['callback_query'])) {
            $callback = $data['callback_query'];

            $this->telegramApi->call('answerCallbackQuery', [
                'callback_query_id' => $callback['id']
            ]);

            if ($callback['data'] === 'date') {
                $date = (new DateTimeImmutable(
                    'now',
                    new DateTimeZone('Europe/Kyiv')
                ))->format('d.m.Y H:i:s');

                $this->telegramApi->call('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "Текущая дата и время: {$date}"
                ]);
            }

            if ($callback['data'] === 'name') {
                $item = $this->cache->getItem($key);
                $item->set(true);
                $item->expiresAfter(600);
                $this->cache->save($item);

                $this->telegramApi->call('sendMessage', [
                    'chat_id' => $chatId,
                    'text' => 'Напиши своё имя:'
                ]);
            }
        }
    }
}

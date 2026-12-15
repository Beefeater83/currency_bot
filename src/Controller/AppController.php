<?php

namespace App\Controller;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AppController extends AbstractController
{
    #[Route('/app', name: 'app_mini', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('app/index.html.twig');
    }

    #[Route('/app/history', name: 'app_history', methods: ['GET'])]
    public function history(): Response
    {
        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('Europe/Kyiv')
        );

        return $this->render('app/history.html.twig', [
            'currentYear' => (int) $now->format('Y'),
            'currentMonth' => (int) $now->format('n'),
        ]);
    }

    #[Route(
        '/api/exchange-rates',
        name: 'app_exchange_rates',
        methods: ['GET']
    )]
    public function rates(
        Request $request,
        HttpClientInterface $httpClient
    ): JsonResponse {
        $date = $request->query->get('date');

        if (
            !is_string($date) ||
            !preg_match('/^\d{8}$/', $date) ||
            !checkdate(
                (int) substr($date, 4, 2),
                (int) substr($date, 6, 2),
                (int) substr($date, 0, 4)
            )
        ) {
            return $this->json([
                'error' => 'Invalid date.'
            ], 400);
        }

        $response = $httpClient->request(
            'GET',
            'https://bank.gov.ua/NBUStatService/v1/statdirectory/exchange',
            [
                'query' => [
                    'date' => $date,
                    'json' => ''
                ],
                'timeout' => 15
            ]
        );

        return $this->json($response->toArray());
    }

    #[Route(
        '/api/exchange-history',
        name: 'app_exchange_history',
        methods: ['GET']
    )]
    public function historyData(
        Request $request,
        HttpClientInterface $httpClient
    ): JsonResponse {
        $year = $request->query->get('year');
        $month = $request->query->get('month');
        $currency = strtoupper(
            (string) $request->query->get('currency', 'USD')
        );

        if (
            !is_string($year) ||
            !preg_match('/^\d{4}$/', $year) ||
            !is_string($month) ||
            !preg_match('/^\d{1,2}$/', $month) ||
            !in_array($currency, ['USD', 'EUR'], true)
        ) {
            return $this->json([
                'error' => 'Invalid parameters.'
            ], 400);
        }

        $year = (int) $year;
        $month = (int) $month;

        $now = new DateTimeImmutable(
            'now',
            new DateTimeZone('Europe/Kyiv')
        );

        if (
            $year < 1996 ||
            $year > (int) $now->format('Y') ||
            !checkdate($month, 1, $year)
        ) {
            return $this->json([
                'error' => 'Invalid period.'
            ], 400);
        }

        $monthStart = new DateTimeImmutable(
            sprintf('%04d-%02d-01', $year, $month),
            new DateTimeZone('Europe/Kyiv')
        );

        if (
            $monthStart->format('Y-m') >
            $now->format('Y-m')
        ) {
            return $this->json([]);
        }

        $monthEnd = $monthStart->modify('last day of this month');

        $today = $now->setTime(0, 0);

        if ($monthEnd > $today) {
            $monthEnd = $today;
        }

        $apiStart = $monthStart->modify('-10 days');

        try {
            $response = $httpClient->request(
                'GET',
                'https://bank.gov.ua/NBU_Exchange/exchange_site',
                [
                    'query' => [
                        'start' => $apiStart->format('Ymd'),
                        'end' => $monthEnd->format('Ymd'),
                        'valcode' => strtolower($currency),
                        'sort' => 'exchangedate',
                        'order' => 'asc',
                        'json' => ''
                    ],
                    'timeout' => 20
                ]
            );

            $rates = $response->toArray();

            $result = [];
            $previousRate = null;

            foreach ($rates as $item) {
                $date = DateTimeImmutable::createFromFormat(
                    '!d.m.Y',
                    $item['exchangedate'] ?? ''
                );

                if (
                    !$date ||
                    !isset($item['rate']) ||
                    !is_numeric($item['rate'])
                ) {
                    continue;
                }

                $rate = (float) $item['rate'];

                if ($date < $monthStart) {
                    $previousRate = $rate;
                    continue;
                }

                if ($date > $monthEnd) {
                    continue;
                }

                $change = $previousRate !== null
                    ? $rate - $previousRate
                    : null;

                $percent = (
                    $previousRate !== null &&
                    $previousRate != 0.0
                )
                    ? ($change / $previousRate) * 100
                    : null;

                $result[] = [
                    'date' => $date->format('d.m.Y'),
                    'rate' => $rate,
                    'change' => $change,
                    'percent' => $percent,
                ];

                $previousRate = $rate;
            }

            return $this->json($result);

        } catch (\Throwable $exception) {
            return $this->json([
                'error' => 'Unable to load exchange history.'
            ], 502);
        }
    }
}

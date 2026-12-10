<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AppController extends AbstractController
{
    #[Route(
        path: '/app',
        name: 'app_mini',
        methods: ['GET']
    )]
    public function index(): Response
    {
        return $this->render('app/index.html.twig');
    }

    #[Route(
        path: '/api/exchange-rates',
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
}

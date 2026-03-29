<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\EventService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    public function __construct(
        private readonly EventService $eventService,
    ) {
    }

    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $events = $this->eventService->getAllEvents();
        
        // Sort by date ascending and take first 6
        usort($events, fn($a, $b) => $a->getDate() <=> $b->getDate());
        $featuredEvents = array_slice($events, 0, 6);

        return $this->render('home/index.html.twig', [
            'events' => $featuredEvents,
        ]);
    }
}

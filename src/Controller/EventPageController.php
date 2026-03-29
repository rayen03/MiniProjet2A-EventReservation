<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ResourceNotFoundException;
use App\Service\EventService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/events')]
final class EventPageController extends AbstractController
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly ReservationService $reservationService,
    ) {
    }

    #[Route('', name: 'app_events')]
    public function index(Request $request): Response
    {
        $events = $this->eventService->getAllEvents();
        
        // Sort by date ascending
        usort($events, fn($a, $b) => $a->getDate() <=> $b->getDate());
        
        // Handle search
        $searchQuery = $request->query->get('q', '');
        if ($searchQuery !== '') {
            $searchLower = strtolower($searchQuery);
            $events = array_filter($events, function($event) use ($searchLower) {
                return str_contains(strtolower($event->getTitle()), $searchLower) ||
                       str_contains(strtolower($event->getLocation()), $searchLower);
            });
        }

        return $this->render('event/index.html.twig', [
            'events' => $events,
            'searchQuery' => $searchQuery,
        ]);
    }

    #[Route('/{id}', name: 'app_event_show')]
    public function show(string $id): Response
    {
        try {
            $event = $this->eventService->getEvent($id);
            
            // Check if current user has a reservation for this event
            $userReservation = null;
            $user = $this->getUser();
            if ($user !== null) {
                $reservations = $this->reservationService->getReservationsByEmail($user->getUserIdentifier());
                foreach ($reservations as $reservation) {
                    if ($reservation->getEvent()->getId() === $event->getId()) {
                        $userReservation = $reservation;
                        break;
                    }
                }
            }
            
            return $this->render('event/show.html.twig', [
                'event' => $event,
                'userReservation' => $userReservation,
            ]);
        } catch (ResourceNotFoundException $e) {
            throw $this->createNotFoundException('Event not found');
        }
    }
}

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
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminPageController extends AbstractController
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly ReservationService $reservationService,
    ) {
    }

    #[Route('', name: 'app_admin')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_admin_events');
    }

    #[Route('/events', name: 'app_admin_events')]
    public function events(): Response
    {
        $events = $this->eventService->getAllEvents();

        return $this->render('admin/events.html.twig', [
            'events' => $events,
        ]);
    }

    #[Route('/events/{id}/reservations', name: 'app_admin_event_reservations')]
    public function eventReservations(string $id): Response
    {
        try {
            $event = $this->eventService->getEvent($id);
            $reservations = $this->reservationService->getReservationsByEvent($event);

            return $this->render('admin/reservations.html.twig', [
                'event' => $event,
                'reservations' => $reservations,
            ]);
        } catch (ResourceNotFoundException $e) {
            throw $this->createNotFoundException('Event not found');
        }
    }
}

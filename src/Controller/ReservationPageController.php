<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\DuplicateReservationException;
use App\Exception\EventFullException;
use App\Exception\ResourceNotFoundException;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservation')]
final class ReservationPageController extends AbstractController
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {
    }

    #[Route('/create', name: 'app_reservation_create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request): Response
    {
        $eventId = $request->request->get('event_id');
        $name = trim($request->request->get('name', ''));
        $email = trim($request->request->get('email', ''));
        $phone = trim($request->request->get('phone', ''));

        // Validate CSRF
        if (!$this->isCsrfTokenValid('reservation', $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token. Please try again.');
            return $this->redirectToRoute('app_event_show', ['id' => $eventId]);
        }

        // Validate inputs
        $errors = [];
        if (empty($name)) {
            $errors[] = 'Name is required';
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required';
        }
        if (empty($phone)) {
            $errors[] = 'Phone is required';
        }

        if (count($errors) > 0) {
            $this->addFlash('error', implode(', ', $errors));
            return $this->redirectToRoute('app_event_show', ['id' => $eventId]);
        }

        try {
            $this->reservationService->createReservation($eventId, $name, $email, $phone);
            $this->addFlash('success', 'Reservation confirmed! You have successfully reserved a spot.');
            return $this->redirectToRoute('app_dashboard');
        } catch (ResourceNotFoundException $e) {
            $this->addFlash('error', 'Event not found');
            return $this->redirectToRoute('app_events');
        } catch (EventFullException $e) {
            $this->addFlash('error', 'This event is fully booked');
            return $this->redirectToRoute('app_event_show', ['id' => $eventId]);
        } catch (DuplicateReservationException $e) {
            $this->addFlash('error', 'You have already reserved this event');
            return $this->redirectToRoute('app_event_show', ['id' => $eventId]);
        }
    }

    #[Route('/{id}/cancel', name: 'app_reservation_cancel', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function cancel(string $id, Request $request): Response
    {
        // Validate CSRF
        if (!$this->isCsrfTokenValid('cancel_reservation', $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token. Please try again.');
            return $this->redirectToRoute('app_dashboard');
        }

        try {
            $user = $this->getUser();
            $this->reservationService->cancelReservation($id, $user->getUserIdentifier());
            $this->addFlash('success', 'Reservation cancelled successfully');
        } catch (ResourceNotFoundException $e) {
            $this->addFlash('error', 'Reservation not found');
        }

        return $this->redirectToRoute('app_dashboard');
    }
}

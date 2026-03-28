<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Exception\DuplicateReservationException;
use App\Exception\EventFullException;
use App\Exception\ResourceNotFoundException;
use App\Repository\EventRepository;
use App\Repository\ReservationRepository;

final class ReservationService
{
    public function __construct(
        private readonly ReservationRepository $reservationRepository,
        private readonly EventRepository $eventRepository,
    ) {
    }

    public function createReservation(string $eventId, string $name, string $email, string $phone): Reservation
    {
        $event = $this->eventRepository->find($eventId);
        if ($event === null) {
            throw new ResourceNotFoundException('Event', $eventId);
        }

        if ($event->getRemainingSeats() <= 0) {
            throw new EventFullException();
        }

        $existing = $this->reservationRepository->findOneBy([
            'event' => $event,
            'email' => $email,
        ]);

        if ($existing !== null) {
            throw new DuplicateReservationException($email, $event->getTitle());
        }

        $reservation = new Reservation();
        $reservation->setEvent($event);
        $reservation->setName($name);
        $reservation->setEmail($email);
        $reservation->setPhone($phone);

        $this->reservationRepository->save($reservation, true);

        return $reservation;
    }

    /** @return array<Reservation> */
    public function getReservationsByEmail(string $email): array
    {
        return $this->reservationRepository->findBy(['email' => $email]);
    }

    /** @return array<Reservation> */
    public function getReservationsByEvent(Event $event): array
    {
        return $this->reservationRepository->findBy(['event' => $event]);
    }

    public function cancelReservation(string $reservationId, string $userEmail): void
    {
        $reservation = $this->reservationRepository->find($reservationId);
        if ($reservation === null) {
            throw new ResourceNotFoundException('Reservation', $reservationId);
        }

        if ($reservation->getEmail() !== $userEmail) {
            throw new ResourceNotFoundException('Reservation', $reservationId);
        }

        $this->reservationRepository->remove($reservation, true);
    }
}

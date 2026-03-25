<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Event;
use App\Exception\ResourceNotFoundException;
use App\Repository\EventRepository;
use Symfony\Component\Uid\Uuid;

final class EventService
{
    public function __construct(
        private readonly EventRepository $eventRepository,
    ) {
    }

    /** @return array<Event> */
    public function getAllEvents(): array
    {
        return $this->eventRepository->findBy([], ['date' => 'ASC']);
    }

    public function getEvent(string $id): Event
    {
        $event = $this->eventRepository->find($id);
        if ($event === null) {
            throw new ResourceNotFoundException('Event', $id);
        }
        return $event;
    }

    public function createEvent(
        string $title,
        string $description,
        \DateTimeImmutable $date,
        string $location,
        int $seats,
        string $image,
    ): Event {
        $event = new Event();
        $event->setTitle($title);
        $event->setDescription($description);
        $event->setDate($date);
        $event->setLocation($location);
        $event->setSeats($seats);
        $event->setImage($image);

        $this->eventRepository->save($event, true);

        return $event;
    }

    public function updateEvent(
        string $id,
        ?string $title = null,
        ?string $description = null,
        ?\DateTimeImmutable $date = null,
        ?string $location = null,
        ?int $seats = null,
        ?string $image = null,
    ): Event {
        $event = $this->getEvent($id);

        if ($title !== null) {
            $event->setTitle($title);
        }
        if ($description !== null) {
            $event->setDescription($description);
        }
        if ($date !== null) {
            $event->setDate($date);
        }
        if ($location !== null) {
            $event->setLocation($location);
        }
        if ($seats !== null) {
            $event->setSeats($seats);
        }
        if ($image !== null) {
            $event->setImage($image);
        }

        $this->eventRepository->save($event, true);

        return $event;
    }

    public function deleteEvent(string $id): void
    {
        $event = $this->getEvent($id);
        $this->eventRepository->remove($event, true);
    }
}

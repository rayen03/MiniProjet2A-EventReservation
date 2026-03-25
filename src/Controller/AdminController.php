<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ResourceNotFoundException;
use App\Service\EventService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin')]
#[IsGranted('ROLE_ADMIN')]
final class AdminController extends AbstractController
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly ReservationService $reservationService,
    ) {
    }

    #[Route('/events', methods: ['GET'])]
    public function listEvents(): JsonResponse
    {
        $events = $this->eventService->getAllEvents();

        $data = array_map(fn($event) => [
            'id' => (string) $event->getId(),
            'title' => $event->getTitle(),
            'description' => $event->getDescription(),
            'date' => $event->getDate()->format('c'),
            'location' => $event->getLocation(),
            'seats' => $event->getSeats(),
            'remainingSeats' => $event->getRemainingSeats(),
            'image' => $event->getImage(),
        ], $events);

        return $this->dataResponse($data);
    }

    #[Route('/events', methods: ['POST'])]
    public function createEvent(Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);

        $errors = $this->validateEventData($data);
        if (count($errors) > 0) {
            return $this->errorResponse(implode(', ', $errors), Response::HTTP_BAD_REQUEST);
        }

        $date = $this->parseDate($data['date']);
        if ($date === null) {
            return $this->errorResponse('Invalid date format', Response::HTTP_BAD_REQUEST);
        }

        $event = $this->eventService->createEvent(
            trim($data['title']),
            trim($data['description']),
            $date,
            trim($data['location']),
            (int) $data['seats'],
            trim($data['image']),
        );

        return $this->dataResponse([
            'id' => (string) $event->getId(),
            'title' => $event->getTitle(),
            'description' => $event->getDescription(),
            'date' => $event->getDate()->format('c'),
            'location' => $event->getLocation(),
            'seats' => $event->getSeats(),
            'image' => $event->getImage(),
        ], Response::HTTP_CREATED);
    }

    #[Route('/events/{id}', methods: ['PUT'])]
    public function updateEvent(string $id, Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);

        $date = null;
        if (isset($data['date'])) {
            $date = $this->parseDate($data['date']);
            if ($date === null) {
                return $this->errorResponse('Invalid date format', Response::HTTP_BAD_REQUEST);
            }
        }

        try {
            $event = $this->eventService->updateEvent(
                $id,
                isset($data['title']) ? trim($data['title']) : null,
                isset($data['description']) ? trim($data['description']) : null,
                $date,
                isset($data['location']) ? trim($data['location']) : null,
                isset($data['seats']) ? (int) $data['seats'] : null,
                isset($data['image']) ? trim($data['image']) : null,
            );

            return $this->dataResponse([
                'id' => (string) $event->getId(),
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'date' => $event->getDate()->format('c'),
                'location' => $event->getLocation(),
                'seats' => $event->getSeats(),
                'remainingSeats' => $event->getRemainingSeats(),
                'image' => $event->getImage(),
            ]);
        } catch (ResourceNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/events/{id}', methods: ['DELETE'])]
    public function deleteEvent(string $id): JsonResponse
    {
        try {
            $this->eventService->deleteEvent($id);
            return $this->dataResponse(null, Response::HTTP_NO_CONTENT);
        } catch (ResourceNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    #[Route('/events/{id}/reservations', methods: ['GET'])]
    public function eventReservations(string $id): JsonResponse
    {
        try {
            $event = $this->eventService->getEvent($id);
            $reservations = $this->reservationService->getReservationsByEvent($event);

            $data = array_map(fn($r) => [
                'id' => (string) $r->getId(),
                'name' => $r->getName(),
                'email' => $r->getEmail(),
                'phone' => $r->getPhone(),
                'createdAt' => $r->getCreatedAt()->format('c'),
            ], $reservations);

            return $this->dataResponse($data);
        } catch (ResourceNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    /** @return array<string> */
    private function validateEventData(array $data): array
    {
        $errors = [];

        if (!isset($data['title']) || !is_string($data['title']) || trim($data['title']) === '') {
            $errors[] = 'title is required';
        }

        if (!isset($data['description']) || !is_string($data['description'])) {
            $errors[] = 'description is required';
        }

        if (!isset($data['date']) || !is_string($data['date'])) {
            $errors[] = 'date is required';
        }

        if (!isset($data['location']) || !is_string($data['location']) || trim($data['location']) === '') {
            $errors[] = 'location is required';
        }

        if (!isset($data['seats']) || (!is_int($data['seats']) && !is_numeric($data['seats']))) {
            $errors[] = 'seats is required and must be a number';
        } elseif ((int) $data['seats'] < 1) {
            $errors[] = 'seats must be at least 1';
        }

        if (!isset($data['image']) || !is_string($data['image'])) {
            $errors[] = 'image is required';
        }

        return $errors;
    }

    private function decodeJson(Request $request): array
    {
        $content = $request->getContent();
        if ($content === '') {
            return [];
        }

        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            return is_array($data) ? $data : [];
        } catch (\JsonException) {
            return [];
        }
    }

    private function dataResponse(mixed $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(['data' => $data, 'error' => null], $status);
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['data' => null, 'error' => ['message' => $message]], $status);
    }

    private function parseDate(string $dateString): ?\DateTimeImmutable
    {
        $formats = [\DateTimeInterface::ATOM, 'Y-m-d\TH:i:sP', 'Y-m-d\TH:i:s', 'Y-m-d'];
        foreach ($formats as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $dateString);
            if ($date !== false) {
                return $date;
            }
        }
        return null;
    }
}

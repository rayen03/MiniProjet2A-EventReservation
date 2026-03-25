<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ResourceNotFoundException;
use App\Service\EventService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/events')]
final class EventController extends AbstractController
{
    public function __construct(
        private readonly EventService $eventService,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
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

    #[Route('/{id}', methods: ['GET'])]
    public function show(string $id): JsonResponse
    {
        try {
            $event = $this->eventService->getEvent($id);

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

    private function dataResponse(mixed $data, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse(['data' => $data, 'error' => null], $status);
    }

    private function errorResponse(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['data' => null, 'error' => ['message' => $message]], $status);
    }
}

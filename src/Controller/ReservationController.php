<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\DuplicateReservationException;
use App\Exception\EventFullException;
use App\Exception\ResourceNotFoundException;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reservations')]
final class ReservationController extends AbstractController
{
    public function __construct(
        private readonly ReservationService $reservationService,
    ) {
    }

    #[Route('', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);

        $errors = $this->validateReservationData($data);
        if (count($errors) > 0) {
            return $this->errorResponse(implode(', ', $errors), Response::HTTP_BAD_REQUEST);
        }

        try {
            $reservation = $this->reservationService->createReservation(
                $data['eventId'],
                trim($data['name']),
                trim($data['email']),
                trim($data['phone']),
            );

            return $this->dataResponse([
                'id' => (string) $reservation->getId(),
                'eventId' => (string) $reservation->getEvent()->getId(),
                'name' => $reservation->getName(),
                'email' => $reservation->getEmail(),
                'phone' => $reservation->getPhone(),
                'createdAt' => $reservation->getCreatedAt()->format('c'),
            ], Response::HTTP_CREATED);
        } catch (ResourceNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        } catch (EventFullException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        } catch (DuplicateReservationException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        }
    }

    #[Route('', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->errorResponse('Not authenticated', Response::HTTP_UNAUTHORIZED);
        }

        $reservations = $this->reservationService->getReservationsByEmail($user->getUserIdentifier());

        $data = array_map(fn($r) => [
            'id' => (string) $r->getId(),
            'eventId' => (string) $r->getEvent()->getId(),
            'eventTitle' => $r->getEvent()->getTitle(),
            'name' => $r->getName(),
            'email' => $r->getEmail(),
            'phone' => $r->getPhone(),
            'createdAt' => $r->getCreatedAt()->format('c'),
        ], $reservations);

        return $this->dataResponse($data);
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function cancel(string $id): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->errorResponse('Not authenticated', Response::HTTP_UNAUTHORIZED);
        }

        try {
            $this->reservationService->cancelReservation($id, $user->getUserIdentifier());
            return $this->dataResponse(null, Response::HTTP_NO_CONTENT);
        } catch (ResourceNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_NOT_FOUND);
        }
    }

    /** @return array<string> */
    private function validateReservationData(array $data): array
    {
        $errors = [];

        if (!isset($data['eventId']) || !is_string($data['eventId']) || trim($data['eventId']) === '') {
            $errors[] = 'eventId is required';
        }

        if (!isset($data['name']) || !is_string($data['name']) || trim($data['name']) === '') {
            $errors[] = 'name is required';
        }

        if (!isset($data['email']) || !is_string($data['email'])) {
            $errors[] = 'email is required';
        } elseif (!filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'email format is invalid';
        }

        if (!isset($data['phone']) || !is_string($data['phone']) || trim($data['phone']) === '') {
            $errors[] = 'phone is required';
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
}

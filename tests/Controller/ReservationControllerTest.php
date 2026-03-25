<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Event;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class ReservationControllerTest extends WebTestCase
{
    public function testCreateReservationWhenEventIsFullReturns409(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('testuser@example.com');

        $event = new Event();
        $event->setTitle('Full Event');
        $event->setDescription('This event is full');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test Location');
        $event->setSeats(1);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->persist($event);
        $em->flush();

        $reservation = new Reservation();
        $reservation->setEvent($event);
        $reservation->setName('First Person');
        $reservation->setEmail('first@example.com');
        $reservation->setPhone('123456789');
        $em->persist($reservation);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('POST', '/api/reservations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'eventId' => (string) $event->getId(),
            'name' => 'Second Person',
            'email' => 'second@example.com',
            'phone' => '987654321',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    public function testCreateReservationWithValidDataReturns201(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('testuser2@example.com');

        $event = new Event();
        $event->setTitle('Available Event');
        $event->setDescription('This event has seats');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test Location');
        $event->setSeats(10);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->persist($event);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('POST', '/api/reservations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'eventId' => (string) $event->getId(),
            'name' => 'Test User',
            'email' => 'testuser2@example.com',
            'phone' => '123456789',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Test User', $data['data']['name']);
    }

    public function testCreateReservationWithoutAuthReturns401(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/reservations', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'eventId' => 'some-id',
            'name' => 'Test',
            'email' => 'test@example.com',
            'phone' => '123',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testDuplicateReservationReturns409(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('duplicate@example.com');

        $event = new Event();
        $event->setTitle('Duplicate Test Event');
        $event->setDescription('Test');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test');
        $event->setSeats(10);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->persist($event);
        $em->flush();

        $reservation = new Reservation();
        $reservation->setEvent($event);
        $reservation->setName('Duplicate Person');
        $reservation->setEmail('duplicate@example.com');
        $reservation->setPhone('123456789');
        $em->persist($reservation);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('POST', '/api/reservations', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'eventId' => (string) $event->getId(),
            'name' => 'Duplicate Person Again',
            'email' => 'duplicate@example.com',
            'phone' => '987654321',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }
}

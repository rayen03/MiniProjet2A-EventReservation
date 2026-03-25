<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class EventControllerTest extends WebTestCase
{
    public function testListEventsWithoutAuthReturns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/events');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testListEventsWithValidToken(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('eventlistuser@example.com');

        $event = new Event();
        $event->setTitle('Listed Event');
        $event->setDescription('Test');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test');
        $event->setSeats(10);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->persist($event);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('GET', '/api/events', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertIsArray($data['data']);
    }

    public function testShowEventReturnsEvent(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('eventshowuser@example.com');

        $event = new Event();
        $event->setTitle('Show Event');
        $event->setDescription('Test Description');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test Location');
        $event->setSeats(50);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->persist($event);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('GET', '/api/events/' . $event->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Show Event', $data['data']['title']);
        $this->assertSame(50, $data['data']['seats']);
    }

    public function testShowNonExistentEventReturns404(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('event404user@example.com');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('GET', '/api/events/00000000-0000-0000-0000-000000000000', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }
}

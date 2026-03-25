<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Admin;
use App\Entity\Event;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminControllerTest extends WebTestCase
{
    public function testDeleteEventWithUserRoleReturns403(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('regularuser@example.com');

        $event = new Event();
        $event->setTitle('Test Event');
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

        $client->request('DELETE', '/api/admin/events/' . $event->getId(), [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDeleteEventWithAdminRoleSucceeds(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $admin = new Admin();
        $admin->setUsername('testadmin');

        $hasher = $container->get(UserPasswordHasherInterface::class);
        $admin->setPassword($hasher->hashPassword($admin, 'password'));

        $event = new Event();
        $event->setTitle('Admin Delete Test');
        $event->setDescription('Test');
        $event->setDate(new \DateTimeImmutable('+1 week'));
        $event->setLocation('Test');
        $event->setSeats(10);
        $event->setImage('test.jpg');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($admin);
        $em->persist($event);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($admin);

        $eventId = (string) $event->getId();

        $client->request('DELETE', '/api/admin/events/' . $eventId, [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_NO_CONTENT);
    }

    public function testCreateEventWithAdminRole(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $admin = new Admin();
        $admin->setUsername('createadmin');

        $hasher = $container->get(UserPasswordHasherInterface::class);
        $admin->setPassword($hasher->hashPassword($admin, 'password'));

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($admin);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($admin);

        $client->request('POST', '/api/admin/events', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => 'New Event',
            'description' => 'A new event',
            'date' => '2026-06-01T10:00:00+00:00',
            'location' => 'Conference Hall',
            'seats' => 100,
            'image' => 'event.jpg',
        ]));

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('New Event', $data['data']['title']);
    }

    public function testListEventsWithoutAuthReturns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/admin/events');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testListEventsWithUserRoleReturns403(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('listuser@example.com');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('GET', '/api/admin/events', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}

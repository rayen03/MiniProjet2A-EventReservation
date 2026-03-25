<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

final class AuthControllerTest extends WebTestCase
{
    public function testMeWithoutTokenReturns401(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/auth/me');

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testMeWithValidTokenReturnsUser(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('test@example.com');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        $jwtManager = $container->get(JWTTokenManagerInterface::class);
        $token = $jwtManager->create($user);

        $client->request('GET', '/api/auth/me', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('test@example.com', $data['data']['email']);
    }

    public function testRegisterOptionsWithValidEmail(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register/options', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['email' => 'newuser@example.com', 'displayName' => 'New User']));

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('challenge', $data['data']);
        $this->assertArrayHasKey('rp', $data['data']);
        $this->assertArrayHasKey('user', $data['data']);
    }

    public function testRegisterOptionsMissingEmailReturns400(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register/options', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([]));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testRegisterOptionsInvalidEmailReturns400(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/register/options', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['email' => 'not-an-email']));

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);
    }

    public function testRegisterOptionsExistingUserReturns409(): void
    {
        $client = static::createClient();
        $container = static::getContainer();

        $user = new User();
        $user->setEmail('existing@example.com');

        $em = $container->get(EntityManagerInterface::class);
        $em->persist($user);
        $em->flush();

        $client->request('POST', '/api/auth/register/options', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode(['email' => 'existing@example.com']));

        $this->assertResponseStatusCodeSame(Response::HTTP_CONFLICT);
    }

    public function testLoginOptionsReturnsChallenge(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/auth/login/options');

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('challenge', $data['data']);
        $this->assertArrayHasKey('rpId', $data['data']);
    }
}

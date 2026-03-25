<?php

declare(strict_types=1);

namespace App\Controller;

use App\Exception\ChallengeNotFoundException;
use App\Exception\InvalidCredentialException;
use App\Exception\UserAlreadyExistsException;
use App\Service\PasskeyAuthService;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Generator\RefreshTokenGeneratorInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly PasskeyAuthService $passkeyService,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly RefreshTokenGeneratorInterface $refreshTokenGenerator,
        private readonly RefreshTokenManagerInterface $refreshTokenManager,
        private readonly RateLimiterFactory $authRegisterLimiter,
        private readonly RateLimiterFactory $authLoginLimiter,
    ) {
    }

    #[Route('/register/options', methods: ['POST'])]
    public function registerOptions(Request $request): JsonResponse
    {
        $limiter = $this->authRegisterLimiter->create($request->getClientIp() ?? 'anonymous');
        if (!$limiter->consume()->isAccepted()) {
            return $this->errorResponse('Too many requests', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $data = $this->decodeJson($request);

        if (!isset($data['email']) || !is_string($data['email'])) {
            return $this->errorResponse('Email is required', Response::HTTP_BAD_REQUEST);
        }

        $email = trim($data['email']);
        $displayName = isset($data['displayName']) && is_string($data['displayName'])
            ? trim($data['displayName'])
            : $email;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->errorResponse('Invalid email format', Response::HTTP_BAD_REQUEST);
        }

        try {
            $options = $this->passkeyService->getRegistrationOptions($email, $displayName);
            return $this->dataResponse($options);
        } catch (UserAlreadyExistsException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_CONFLICT);
        }
    }

    #[Route('/register/verify', methods: ['POST'])]
    public function registerVerify(Request $request): JsonResponse
    {
        $content = $request->getContent();
        if ($content === '') {
            return $this->errorResponse('Request body is required', Response::HTTP_BAD_REQUEST);
        }

        try {
            $user = $this->passkeyService->verifyRegistration($content);
            $tokens = $this->generateTokens($user);
            return $this->dataResponse($tokens, Response::HTTP_CREATED);
        } catch (ChallengeNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (InvalidCredentialException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_UNAUTHORIZED);
        }
    }

    #[Route('/login/options', methods: ['POST'])]
    public function loginOptions(Request $request): JsonResponse
    {
        $limiter = $this->authLoginLimiter->create($request->getClientIp() ?? 'anonymous');
        if (!$limiter->consume()->isAccepted()) {
            return $this->errorResponse('Too many requests', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $options = $this->passkeyService->getLoginOptions();
        return $this->dataResponse($options);
    }

    #[Route('/login/verify', methods: ['POST'])]
    public function loginVerify(Request $request): JsonResponse
    {
        $content = $request->getContent();
        if ($content === '') {
            return $this->errorResponse('Request body is required', Response::HTTP_BAD_REQUEST);
        }

        try {
            $user = $this->passkeyService->verifyLogin($content);
            $tokens = $this->generateTokens($user);
            return $this->dataResponse($tokens);
        } catch (ChallengeNotFoundException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (InvalidCredentialException $e) {
            return $this->errorResponse($e->getMessage(), Response::HTTP_UNAUTHORIZED);
        }
    }

    #[Route('/me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();
        if ($user === null) {
            return $this->errorResponse('Not authenticated', Response::HTTP_UNAUTHORIZED);
        }

        return $this->dataResponse([
            'id' => $user->getUserIdentifier(),
            'email' => $user->getUserIdentifier(),
            'roles' => $user->getRoles(),
        ]);
    }

    private function generateTokens(object $user): array
    {
        $jwt = $this->jwtManager->create($user);
        $refreshToken = $this->refreshTokenGenerator->createForUserWithTtl($user, 2592000);
        $this->refreshTokenManager->save($refreshToken);

        return [
            'token' => $jwt,
            'refresh_token' => $refreshToken->getRefreshToken(),
        ];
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

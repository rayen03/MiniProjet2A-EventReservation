<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use App\Entity\WebauthnCredential;
use App\Exception\ChallengeNotFoundException;
use App\Exception\InvalidCredentialException;
use App\Exception\UserAlreadyExistsException;
use App\Repository\UserRepository;
use App\Repository\WebauthnCredentialRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialSource;
use Webauthn\PublicKeyCredentialUserEntity;

final class PasskeyAuthService
{
    private const SESSION_REGISTRATION = 'webauthn_registration';
    private const SESSION_LOGIN = 'webauthn_login';
    private const CHALLENGE_LENGTH = 32;
    private const TIMEOUT = 60000;

    private AttestationStatementSupportManager $attestationManager;
    private CeremonyStepManagerFactory $ceremonyFactory;

    public function __construct(
        private readonly string $rpId,
        private readonly string $rpName,
        private readonly RequestStack $requestStack,
        private readonly UserRepository $userRepository,
        private readonly WebauthnCredentialRepository $credentialRepository,
        private readonly LoggerInterface $webauthnLogger,
    ) {
        // Initialize AttestationStatementSupportManager with required supports
        $this->attestationManager = new AttestationStatementSupportManager();
        $this->attestationManager->add(new NoneAttestationStatementSupport());
        
        // Initialize CeremonyStepManagerFactory and configure it with the attestation manager
        $this->ceremonyFactory = new CeremonyStepManagerFactory();
        $this->ceremonyFactory->setAttestationStatementSupportManager($this->attestationManager);
    }

    public function getRegistrationOptions(string $email, string $displayName): array
    {
        $existingUser = $this->userRepository->findByEmail($email);
        if ($existingUser !== null) {
            throw new UserAlreadyExistsException($email);
        }

        $userId = Uuid::v7()->toBinary();
        $userEntity = new PublicKeyCredentialUserEntity(
            $email,
            $userId,
            $displayName
        );

        $rpEntity = new PublicKeyCredentialRpEntity($this->rpName, $this->rpId);

        $challenge = random_bytes(self::CHALLENGE_LENGTH);

        $pubKeyCredParams = [
            new PublicKeyCredentialParameters('public-key', -7),   // ES256
            new PublicKeyCredentialParameters('public-key', -257), // RS256
        ];

        $authenticatorSelection = new AuthenticatorSelectionCriteria(
            authenticatorAttachment: null,
            residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
            userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_PREFERRED,
        );

        $options = new PublicKeyCredentialCreationOptions(
            rp: $rpEntity,
            user: $userEntity,
            challenge: $challenge,
            pubKeyCredParams: $pubKeyCredParams,
            authenticatorSelection: $authenticatorSelection,
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            timeout: self::TIMEOUT,
        );

        $session = $this->requestStack->getSession();
        $session->set(self::SESSION_REGISTRATION, [
            'options' => $this->serializeOptions($options),
            'email' => $email,
            'displayName' => $displayName,
        ]);

        $this->webauthnLogger->debug('Registration options created', ['email' => $email]);

        return $this->optionsToArray($options);
    }

    public function verifyRegistration(string $response): User
    {
        $session = $this->requestStack->getSession();
        $data = $session->get(self::SESSION_REGISTRATION);
        $session->remove(self::SESSION_REGISTRATION);

        if ($data === null) {
            throw new ChallengeNotFoundException();
        }

        $options = $this->deserializeCreationOptions($data['options']);
        $email = $data['email'];
        $displayName = $data['displayName'];

        try {
            $serializer = (new WebauthnSerializerFactory($this->attestationManager))->create();
            $credential = $serializer->deserialize($response, PublicKeyCredential::class, 'json');

            if (!$credential->response instanceof AuthenticatorAttestationResponse) {
                throw new InvalidCredentialException('Invalid attestation response');
            }

            // Create CeremonyStepManager for registration validation
            $ceremonyStepManager = $this->ceremonyFactory->creationCeremony();
            
            // In webauthn-lib v4.9.x, the validator constructor signature is:
            // __construct(?AttestationStatementSupportManager, ..., ?CeremonyStepManager)
            // Pass null for deprecated params and CeremonyStepManager as LAST argument
            $validator = new AuthenticatorAttestationResponseValidator(
                attestationStatementSupportManager: null,
                publicKeyCredentialSourceRepository: null,
                tokenBindingHandler: null,
                extensionOutputCheckerHandler: null,
                eventDispatcher: null,
                ceremonyStepManager: $ceremonyStepManager,
            );

            $credentialSource = $validator->check(
                $credential->response,
                $options,
                $this->rpId,
            );

            $user = new User();
            $user->setEmail($email);
            $this->userRepository->save($user, true);

            $this->credentialRepository->saveCredentialSource($credentialSource, $user, $displayName);

            $this->webauthnLogger->info('User registered with passkey', ['email' => $email]);

            return $user;
        } catch (\Throwable $e) {
            $this->webauthnLogger->error('Registration verification failed', [
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new InvalidCredentialException($e->getMessage());
        }
    }

    public function getLoginOptions(): array
    {
        $challenge = random_bytes(self::CHALLENGE_LENGTH);

        $options = new PublicKeyCredentialRequestOptions(
            challenge: $challenge,
            rpId: $this->rpId,
            timeout: self::TIMEOUT,
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_PREFERRED,
        );

        $session = $this->requestStack->getSession();
        $session->set(self::SESSION_LOGIN, $this->serializeRequestOptions($options));

        $this->webauthnLogger->debug('Login options created');

        return [
            'challenge' => $this->base64UrlEncode($options->challenge),
            'timeout' => $options->timeout,
            'rpId' => $options->rpId,
            'userVerification' => $options->userVerification,
        ];
    }

    public function verifyLogin(string $response): User
    {
        $session = $this->requestStack->getSession();
        $optionsData = $session->get(self::SESSION_LOGIN);
        $session->remove(self::SESSION_LOGIN);

        if ($optionsData === null) {
            throw new ChallengeNotFoundException();
        }

        $options = $this->deserializeRequestOptions($optionsData);

        try {
            $serializer = (new WebauthnSerializerFactory($this->attestationManager))->create();
            $credential = $serializer->deserialize($response, PublicKeyCredential::class, 'json');

            if (!$credential->response instanceof AuthenticatorAssertionResponse) {
                throw new InvalidCredentialException('Invalid assertion response');
            }

            $credentialId = $credential->rawId;
            $webauthnCredential = $this->credentialRepository->findByCredentialId($credentialId);

            if ($webauthnCredential === null) {
                throw new InvalidCredentialException('Credential not found');
            }

            $credentialSource = $webauthnCredential->getCredentialSource();

            // Create CeremonyStepManager for login validation
            $ceremonyStepManager = $this->ceremonyFactory->requestCeremony();
            
            // In webauthn-lib v4.9.x, the validator constructor signature is:
            // __construct(?CredentialRepository, ..., ?CeremonyStepManager)
            // Pass null for deprecated params and CeremonyStepManager as LAST argument
            $validator = new AuthenticatorAssertionResponseValidator(
                publicKeyCredentialSourceRepository: null,
                tokenBindingHandler: null,
                extensionOutputCheckerHandler: null,
                algorithmManager: null,
                eventDispatcher: null,
                ceremonyStepManager: $ceremonyStepManager,
            );

            $validator->check(
                $credentialSource,
                $credential->response,
                $options,
                $this->rpId,
                $credentialSource->userHandle,
            );

            $this->credentialRepository->updateCredentialSource($credentialSource);

            $user = $webauthnCredential->getUser();

            $this->webauthnLogger->info('User logged in with passkey', ['email' => $user->getEmail()]);

            return $user;
        } catch (\Throwable $e) {
            $this->webauthnLogger->error('Login verification failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw new InvalidCredentialException($e->getMessage());
        }
    }

    /** @return array<PublicKeyCredentialDescriptor> */
    private function getExcludedCredentials(User $user): array
    {
        $sources = $this->credentialRepository->findCredentialSourcesByUser($user);
        return array_map(
            fn(PublicKeyCredentialSource $source) => new PublicKeyCredentialDescriptor(
                'public-key',
                $source->publicKeyCredentialId
            ),
            $sources
        );
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function optionsToArray(PublicKeyCredentialCreationOptions $options): array
    {
        return [
            'challenge' => $this->base64UrlEncode($options->challenge),
            'rp' => [
                'name' => $options->rp->name,
                'id' => $options->rp->id,
            ],
            'user' => [
                'id' => $this->base64UrlEncode($options->user->id),
                'name' => $options->user->name,
                'displayName' => $options->user->displayName,
            ],
            'pubKeyCredParams' => array_map(
                fn(PublicKeyCredentialParameters $p) => ['type' => $p->type, 'alg' => $p->alg],
                $options->pubKeyCredParams
            ),
            'timeout' => $options->timeout,
            'attestation' => $options->attestation,
            'authenticatorSelection' => [
                'residentKey' => $options->authenticatorSelection?->residentKey,
                'userVerification' => $options->authenticatorSelection?->userVerification,
            ],
        ];
    }

    private function serializeOptions(PublicKeyCredentialCreationOptions $options): array
    {
        return [
            'challenge' => base64_encode($options->challenge),
            'rp_name' => $options->rp->name,
            'rp_id' => $options->rp->id,
            'user_id' => base64_encode($options->user->id),
            'user_name' => $options->user->name,
            'user_display_name' => $options->user->displayName,
            'timeout' => $options->timeout,
        ];
    }

    private function deserializeCreationOptions(array $data): PublicKeyCredentialCreationOptions
    {
        $rpEntity = new PublicKeyCredentialRpEntity($data['rp_name'], $data['rp_id']);
        $userEntity = new PublicKeyCredentialUserEntity(
            $data['user_name'],
            base64_decode($data['user_id']),
            $data['user_display_name']
        );

        return new PublicKeyCredentialCreationOptions(
            rp: $rpEntity,
            user: $userEntity,
            challenge: base64_decode($data['challenge']),
            pubKeyCredParams: [
                new PublicKeyCredentialParameters('public-key', -7),
                new PublicKeyCredentialParameters('public-key', -257),
            ],
            timeout: $data['timeout'],
        );
    }

    private function serializeRequestOptions(PublicKeyCredentialRequestOptions $options): array
    {
        return [
            'challenge' => base64_encode($options->challenge),
            'rp_id' => $options->rpId,
            'timeout' => $options->timeout,
            'user_verification' => $options->userVerification,
        ];
    }

    private function deserializeRequestOptions(array $data): PublicKeyCredentialRequestOptions
    {
        return new PublicKeyCredentialRequestOptions(
            challenge: base64_decode($data['challenge']),
            rpId: $data['rp_id'],
            timeout: $data['timeout'],
            userVerification: $data['user_verification'],
        );
    }
}

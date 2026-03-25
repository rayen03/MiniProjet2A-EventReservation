<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\User;
use App\Entity\WebauthnCredential;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Webauthn\PublicKeyCredentialSource;

/**
 * @extends ServiceEntityRepository<WebauthnCredential>
 */
final class WebauthnCredentialRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WebauthnCredential::class);
    }

    public function save(WebauthnCredential $credential, bool $flush = false): void
    {
        $this->getEntityManager()->persist($credential);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByCredentialId(string $credentialId): ?WebauthnCredential
    {
        $credentials = $this->findAll();
        foreach ($credentials as $credential) {
            $source = $credential->getCredentialSource();
            if ($source->publicKeyCredentialId === $credentialId) {
                return $credential;
            }
        }
        return null;
    }

    /** @return array<PublicKeyCredentialSource> */
    public function findCredentialSourcesByUser(User $user): array
    {
        $credentials = $this->findBy(['user' => $user]);
        return array_map(
            fn(WebauthnCredential $c) => $c->getCredentialSource(),
            $credentials
        );
    }

    public function findCredentialSourceByCredentialId(string $credentialId): ?PublicKeyCredentialSource
    {
        $credential = $this->findByCredentialId($credentialId);
        return $credential?->getCredentialSource();
    }

    public function saveCredentialSource(PublicKeyCredentialSource $source, User $user, string $name): void
    {
        $credential = new WebauthnCredential();
        $credential->setUser($user);
        $credential->setCredentialSource($source);
        $credential->setName($name);
        $this->save($credential, true);
    }

    public function updateCredentialSource(PublicKeyCredentialSource $source): void
    {
        $credential = $this->findByCredentialId($source->publicKeyCredentialId);
        if ($credential !== null) {
            $credential->setCredentialSource($source);
            $credential->touch();
            $this->getEntityManager()->flush();
        }
    }
}

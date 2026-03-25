<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Reservation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
final class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    public function save(Reservation $reservation, bool $flush = false): void
    {
        $this->getEntityManager()->persist($reservation);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Reservation $reservation, bool $flush = false): void
    {
        $this->getEntityManager()->remove($reservation);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByEventAndEmail(Event $event, string $email): ?Reservation
    {
        return $this->findOneBy(['event' => $event, 'email' => $email]);
    }

    /** @return array<Reservation> */
    public function findByEmail(string $email): array
    {
        return $this->findBy(['email' => $email], ['createdAt' => 'DESC']);
    }

    /** @return array<Reservation> */
    public function findByEvent(Event $event): array
    {
        return $this->findBy(['event' => $event], ['createdAt' => 'DESC']);
    }

    public function countByEvent(Event $event): int
    {
        return $this->count(['event' => $event]);
    }
}

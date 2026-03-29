<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Admin;
use App\Entity\Event;
use App\Entity\RefreshToken;
use App\Entity\Reservation;
use App\Entity\User;
use App\Entity\WebauthnCredential;
use App\Repository\AdminRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:seed-demo-data',
    description: 'Populate the database with realistic, repeatable demo data.',
)]
final class SeedDemoDataCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminRepository $adminRepository,
        private readonly UserRepository $userRepository,
        private readonly ReservationRepository $reservationRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('reset', null, InputOption::VALUE_NONE, 'Delete existing demo-related data before seeding.')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'Seed for deterministic random generation.', '20260328')
            ->addOption('events', null, InputOption::VALUE_REQUIRED, 'Number of events to generate.', '20')
            ->addOption('users', null, InputOption::VALUE_REQUIRED, 'Number of demo users to generate.', '15')
            ->addOption('max-fill', null, InputOption::VALUE_REQUIRED, 'Maximum seat fill ratio per event (0-1).', '0.80')
            ->addOption('start-date', null, InputOption::VALUE_REQUIRED, 'Start date for generated events (Y-m-d).', '2026-04-01')
            ->addOption('admin-password', null, InputOption::VALUE_REQUIRED, 'Password for demo admin accounts.', 'admin123')
            ->addOption('user-password', null, InputOption::VALUE_REQUIRED, 'Password for demo user accounts.', 'user123');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $seed = $this->readIntOption($input, 'seed', 1);
        $eventsCount = $this->readIntOption($input, 'events', 1);
        $usersCount = $this->readIntOption($input, 'users', 1);
        $maxFill = $this->readFloatOption($input, 'max-fill', 0.1, 1.0);
        $startDate = $this->readDateOption($input, 'start-date');
        $adminPassword = (string) $input->getOption('admin-password');
        $userPassword = (string) $input->getOption('user-password');
        $reset = (bool) $input->getOption('reset');

        mt_srand($seed);

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();

        try {
            if ($reset) {
                $this->resetData();
                $io->note('Existing data cleared successfully.');
            }

            [$adminCreated, $adminUpdated] = $this->seedAdmins($adminPassword);
            [$userEmails, $usersCreated, $usersUpdated] = $this->seedUsers($usersCount, $userPassword);
            [$events, $eventsCreated, $eventsUpdated] = $this->seedEvents($eventsCount, $startDate);
            $reservationsCreated = $this->seedReservations($events, $userEmails, $maxFill);

            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            $connection->rollBack();
            $io->error(sprintf('Seeding failed: %s', $exception->getMessage()));
            return Command::FAILURE;
        }

        $io->success('Demo data generated successfully.');
        $io->table(
            ['Metric', 'Value'],
            [
                ['Seed', (string) $seed],
                ['Start date', $startDate->format('Y-m-d')],
                ['Admins created', (string) $adminCreated],
                ['Admins updated', (string) $adminUpdated],
                ['Users created', (string) $usersCreated],
                ['Users updated', (string) $usersUpdated],
                ['Events created', (string) $eventsCreated],
                ['Events updated', (string) $eventsUpdated],
                ['Reservations created', (string) $reservationsCreated],
            ],
        );

        $io->writeln('Run with --reset for a clean slate, or keep rerunning with the same --seed for deterministic results.');

        return Command::SUCCESS;
    }

    private function resetData(): void
    {
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\Reservation r')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\WebauthnCredential wc')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\RefreshToken rt')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\Event e')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\User u')->execute();
        $this->entityManager->createQuery('DELETE FROM App\\Entity\\Admin a')->execute();
        $this->entityManager->clear();
    }

    /** @return array{0:int, 1:int} */
    private function seedAdmins(string $plainPassword): array
    {
        $created = 0;
        $updated = 0;

        $adminDefinitions = [
            ['username' => 'admin'],
            ['username' => 'events-manager'],
        ];

        foreach ($adminDefinitions as $definition) {
            $admin = $this->adminRepository->findOneBy(['username' => $definition['username']]);
            if ($admin === null) {
                $admin = (new Admin())->setUsername($definition['username']);
                $this->entityManager->persist($admin);
                ++$created;
            } else {
                ++$updated;
            }

            $admin->setPassword($this->passwordHasher->hashPassword($admin, $plainPassword));
        }

        return [$created, $updated];
    }

    /** @return array{0:array<string>, 1:int, 2:int} */
    private function seedUsers(int $count, string $plainPassword): array
    {
        $created = 0;
        $updated = 0;
        $emails = [];

        $firstNames = ['Sami', 'Amina', 'Youssef', 'Meriem', 'Omar', 'Nour', 'Karim', 'Rim', 'Firas', 'Hiba'];
        $lastNames = ['BenAli', 'Trabelsi', 'Mansouri', 'Jebali', 'Zouari', 'Gharbi', 'Sassi', 'Khalfallah', 'Ayari', 'Mrad'];

        for ($i = 0; $i < $count; ++$i) {
            $firstName = $firstNames[$i % count($firstNames)];
            $lastName = $lastNames[(int) (($i * 3) % count($lastNames))];
            $email = strtolower(sprintf('%s.%s%d@demo.local', $firstName, $lastName, $i + 1));

            $user = $this->userRepository->findByEmail($email);
            if ($user === null) {
                $user = (new User())
                    ->setEmail($email)
                    ->setRoles(['ROLE_USER']);
                $this->entityManager->persist($user);
                ++$created;
            } else {
                ++$updated;
            }

            $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));
            $emails[] = $email;
        }

        return [$emails, $created, $updated];
    }

    /** @return array{0:array<Event>, 1:int, 2:int} */
    private function seedEvents(int $count, \DateTimeImmutable $startDate): array
    {
        $created = 0;
        $updated = 0;
        $events = [];

        $topics = ['Tech Meetup', 'Startup Night', 'AI Workshop', 'Jazz Evening', 'Design Sprint', 'Career Fair', 'Cinema Club', 'Book Circle'];
        $cities = ['Sousse', 'Tunis', 'Monastir', 'Sfax', 'Nabeul'];
        $venues = ['Innovation Hub', 'City Theater', 'Tech Park', 'Cultural Center', 'Campus Hall'];
        $images = [
            'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1470229538611-16ba8c7ffbd7?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=1200&q=80',
            'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=1200&q=80',
        ];

        for ($i = 0; $i < $count; ++$i) {
            $topic = $topics[$i % count($topics)];
            $city = $cities[(int) (($i * 2 + 1) % count($cities))];
            $venue = $venues[(int) (($i * 3 + 2) % count($venues))];

            $date = $startDate
                ->setTime(9 + ($i % 10), ($i % 2) * 30)
                ->modify(sprintf('+%d day', $i * 2));

            $title = sprintf('%s %d', $topic, 100 + $i);
            $location = sprintf('%s, %s', $venue, $city);
            $description = sprintf(
                '%s brings speakers, live demos, and networking sessions for students and professionals in %s. Practical sessions and Q&A make this event useful for both beginners and advanced attendees.',
                $topic,
                $city,
            );
            $seats = 30 + (($i * 11) % 140);
            $image = $images[$i % count($images)];

            $event = $this->entityManager->getRepository(Event::class)->findOneBy([
                'title' => $title,
                'date' => $date,
                'location' => $location,
            ]);

            if (!$event instanceof Event) {
                $event = new Event();
                $this->entityManager->persist($event);
                ++$created;
            } else {
                ++$updated;
            }

            $event
                ->setTitle($title)
                ->setDescription($description)
                ->setDate($date)
                ->setLocation($location)
                ->setSeats($seats)
                ->setImage($image);

            $events[] = $event;
        }

        return [$events, $created, $updated];
    }

    /** @param array<Event> $events */
    private function seedReservations(array $events, array $userEmails, float $maxFill): int
    {
        $created = 0;

        foreach ($events as $eventIndex => $event) {
            $minReservations = (int) floor($event->getSeats() * 0.25);
            $maxReservations = (int) floor($event->getSeats() * $maxFill);
            $targetReservations = max(1, $this->randInt($minReservations, max($minReservations, $maxReservations)));

            $usedEmails = [];
            for ($i = 0; $i < $targetReservations; ++$i) {
                $email = $this->pickReservationEmail($eventIndex, $i, $userEmails, $usedEmails);
                if (isset($usedEmails[$email])) {
                    continue;
                }

                $existing = $this->reservationRepository->findByEventAndEmail($event, $email);
                if ($existing instanceof Reservation) {
                    $usedEmails[$email] = true;
                    continue;
                }

                $reservation = (new Reservation())
                    ->setEvent($event)
                    ->setEmail($email)
                    ->setName($this->nameFromEmail($email))
                    ->setPhone($this->generatePhone($eventIndex, $i));

                $this->entityManager->persist($reservation);
                $usedEmails[$email] = true;
                ++$created;
            }
        }

        return $created;
    }

    /** @param array<string> $userEmails */
    /** @param array<string, bool> $usedEmails */
    private function pickReservationEmail(int $eventIndex, int $position, array $userEmails, array $usedEmails): string
    {
        if ($position % 3 !== 0) {
            $candidate = $userEmails[$this->randInt(0, count($userEmails) - 1)];
            if (!isset($usedEmails[$candidate])) {
                return $candidate;
            }
        }

        return sprintf('guest.%d.%d@mail.test', $eventIndex + 1, $position + 1);
    }

    private function nameFromEmail(string $email): string
    {
        $local = explode('@', $email)[0] ?? 'Guest';
        $parts = preg_split('/[._-]+/', $local) ?: [];
        $parts = array_filter($parts, static fn(string $part): bool => $part !== '' && !ctype_digit($part));

        if ($parts === []) {
            return 'Guest Attendee';
        }

        return implode(' ', array_map(static fn(string $part): string => ucfirst($part), $parts));
    }

    private function generatePhone(int $eventIndex, int $reservationIndex): string
    {
        $suffix = ($eventIndex * 37 + $reservationIndex * 19) % 10000;
        return sprintf('+216 5%03d %04d', ($eventIndex % 900) + 100, $suffix);
    }

    private function randInt(int $min, int $max): int
    {
        if ($max <= $min) {
            return $min;
        }

        return mt_rand($min, $max);
    }

    private function readIntOption(InputInterface $input, string $name, int $min): int
    {
        $value = (int) $input->getOption($name);
        if ($value < $min) {
            throw new \InvalidArgumentException(sprintf('Option --%s must be >= %d.', $name, $min));
        }

        return $value;
    }

    private function readFloatOption(InputInterface $input, string $name, float $min, float $max): float
    {
        $value = (float) $input->getOption($name);
        if ($value < $min || $value > $max) {
            throw new \InvalidArgumentException(sprintf('Option --%s must be between %.2f and %.2f.', $name, $min, $max));
        }

        return $value;
    }

    private function readDateOption(InputInterface $input, string $name): \DateTimeImmutable
    {
        $value = (string) $input->getOption($name);
        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        if (!$date instanceof \DateTimeImmutable) {
            throw new \InvalidArgumentException(sprintf('Option --%s must follow the Y-m-d format.', $name));
        }

        return $date;
    }
}

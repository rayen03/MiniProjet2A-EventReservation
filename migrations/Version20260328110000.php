<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260328110000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seed 20 demo events and 10 demo users with deterministic IDs';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
INSERT INTO event (id, title, description, date, location, seats, image) VALUES
('8dd5b98c-4d2d-4d39-9df2-000000000001', 'AI Workshop 101', 'Hands-on introduction to practical AI tooling and real-world use cases.', '2026-04-02 10:00:00', 'Innovation Hub, Sousse', 80, 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000002', 'Startup Pitch Night', 'Early-stage founders pitch their products to mentors and investors.', '2026-04-04 18:00:00', 'City Theater, Tunis', 120, 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000003', 'Design Sprint Bootcamp', 'Rapid product design workshop focused on collaboration and prototyping.', '2026-04-06 09:30:00', 'Tech Park, Sfax', 60, 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000004', 'Cloud Native Meetup', 'Best practices for containerized services, observability, and scaling.', '2026-04-08 17:30:00', 'Campus Hall, Monastir', 90, 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000005', 'Cybersecurity Essentials', 'Security fundamentals, OWASP insights, and live threat modeling demos.', '2026-04-10 11:00:00', 'Innovation Hub, Nabeul', 70, 'https://images.unsplash.com/photo-1563013544-824ae1b704d3?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000006', 'Data Engineering Day', 'Pipelines, ETL patterns, and analytics architecture for modern teams.', '2026-04-12 10:30:00', 'Tech Park, Tunis', 100, 'https://images.unsplash.com/photo-1551281044-8b5bd0f3a2d1?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000007', 'Product Management Forum', 'Product strategy, roadmap planning, and user research methods.', '2026-04-14 16:00:00', 'Cultural Center, Sousse', 85, 'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000008', 'Frontend Trends 2026', 'State of frontend tooling, accessibility, and performance tuning.', '2026-04-16 14:00:00', 'Campus Hall, Tunis', 110, 'https://images.unsplash.com/photo-1467232004584-a241de8bcf5d?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000009', 'Backend Architecture Clinic', 'Event-driven systems, APIs, and resilient backend design patterns.', '2026-04-18 09:00:00', 'Innovation Hub, Sfax', 95, 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000a', 'Open Source Contributor Day', 'Guided contributions to open source projects with maintainer support.', '2026-04-20 10:00:00', 'City Theater, Monastir', 75, 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000b', 'DevOps Hands-On Lab', 'CI/CD workflows, release strategies, and deployment automation.', '2026-04-22 13:30:00', 'Tech Park, Nabeul', 88, 'https://images.unsplash.com/photo-1474631245212-32dc3c8310c6?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000c', 'Mobile App Builder Summit', 'Cross-platform mobile development and UX design deep dive.', '2026-04-24 15:00:00', 'Campus Hall, Sousse', 105, 'https://images.unsplash.com/photo-1512941937669-90a1b58e7e9c?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000d', 'Career Fair for Engineers', 'Recruiters and engineering teams meet students and junior developers.', '2026-04-26 09:30:00', 'Cultural Center, Tunis', 150, 'https://images.unsplash.com/photo-1559136555-9303baea8ebd?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000e', 'UX Research Workshop', 'Methods to run user interviews, usability tests, and synthesize findings.', '2026-04-28 11:30:00', 'Innovation Hub, Monastir', 65, 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-00000000000f', 'NoSQL and Graph Databases', 'Comparing data modeling strategies beyond relational systems.', '2026-04-30 17:00:00', 'Tech Park, Sousse', 92, 'https://images.unsplash.com/photo-1544383835-bda2bc66a55d?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000010', 'Testing Strategies Masterclass', 'Unit, integration, and contract testing with practical exercises.', '2026-05-02 10:00:00', 'City Theater, Nabeul', 78, 'https://images.unsplash.com/photo-1516116216624-53e697fedbea?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000011', 'API Design and Governance', 'REST and event API design standards for scalable organizations.', '2026-05-04 14:30:00', 'Campus Hall, Sfax', 83, 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000012', 'FinTech Innovation Meetup', 'Payment systems, compliance basics, and digital finance trends.', '2026-05-06 18:30:00', 'Innovation Hub, Tunis', 115, 'https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000013', 'Green Tech and Sustainability', 'Climate-focused products and sustainable software operations.', '2026-05-08 10:30:00', 'Cultural Center, Sousse', 72, 'https://images.unsplash.com/photo-1497436072909-60f360e1d4b1?auto=format&fit=crop&w=1200&q=80'),
('8dd5b98c-4d2d-4d39-9df2-000000000014', 'Community Hackathon', 'One-day hackathon for rapid prototyping and team collaboration.', '2026-05-10 08:30:00', 'Tech Park, Monastir', 140, 'https://images.unsplash.com/photo-1504384764586-bb4cdc1707b0?auto=format&fit=crop&w=1200&q=80')
ON CONFLICT (id) DO UPDATE SET
    title = EXCLUDED.title,
    description = EXCLUDED.description,
    date = EXCLUDED.date,
    location = EXCLUDED.location,
    seats = EXCLUDED.seats,
    image = EXCLUDED.image;
SQL);

        $this->addSql(<<<'SQL'
INSERT INTO "user" (id, email, roles, password) VALUES
('39fcb6da-1b6d-4a56-915b-000000000001', 'amine.benali1@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000002', 'meriem.trabelsi2@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000003', 'youssef.mansouri3@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000004', 'nour.jebali4@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000005', 'karim.zouari5@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000006', 'rim.gharbi6@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000007', 'firas.sassi7@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000008', 'hiba.khalfallah8@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-000000000009', 'sami.ayari9@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG'),
('39fcb6da-1b6d-4a56-915b-00000000000a', 'amina.mrad10@demo.local', '["ROLE_USER"]', '$2y$12$6r2AnYpuHqxR9CFtMtWUbuf3F5cr0TKErPgbdlBTHJuUi6zEsvBlG')
ON CONFLICT (id) DO UPDATE SET
    email = EXCLUDED.email,
    roles = EXCLUDED.roles,
    password = EXCLUDED.password;
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql("DELETE FROM \"user\" WHERE id IN ('39fcb6da-1b6d-4a56-915b-000000000001','39fcb6da-1b6d-4a56-915b-000000000002','39fcb6da-1b6d-4a56-915b-000000000003','39fcb6da-1b6d-4a56-915b-000000000004','39fcb6da-1b6d-4a56-915b-000000000005','39fcb6da-1b6d-4a56-915b-000000000006','39fcb6da-1b6d-4a56-915b-000000000007','39fcb6da-1b6d-4a56-915b-000000000008','39fcb6da-1b6d-4a56-915b-000000000009','39fcb6da-1b6d-4a56-915b-00000000000a')");

        $this->addSql("DELETE FROM event WHERE id IN ('8dd5b98c-4d2d-4d39-9df2-000000000001','8dd5b98c-4d2d-4d39-9df2-000000000002','8dd5b98c-4d2d-4d39-9df2-000000000003','8dd5b98c-4d2d-4d39-9df2-000000000004','8dd5b98c-4d2d-4d39-9df2-000000000005','8dd5b98c-4d2d-4d39-9df2-000000000006','8dd5b98c-4d2d-4d39-9df2-000000000007','8dd5b98c-4d2d-4d39-9df2-000000000008','8dd5b98c-4d2d-4d39-9df2-000000000009','8dd5b98c-4d2d-4d39-9df2-00000000000a','8dd5b98c-4d2d-4d39-9df2-00000000000b','8dd5b98c-4d2d-4d39-9df2-00000000000c','8dd5b98c-4d2d-4d39-9df2-00000000000d','8dd5b98c-4d2d-4d39-9df2-00000000000e','8dd5b98c-4d2d-4d39-9df2-00000000000f','8dd5b98c-4d2d-4d39-9df2-000000000010','8dd5b98c-4d2d-4d39-9df2-000000000011','8dd5b98c-4d2d-4d39-9df2-000000000012','8dd5b98c-4d2d-4d39-9df2-000000000013','8dd5b98c-4d2d-4d39-9df2-000000000014')");
    }
}

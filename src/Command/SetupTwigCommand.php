<?php

declare(strict_types=1);

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(
    name: 'app:setup-twig',
    description: 'Creates directory structure and template files for Twig migration',
)]
final class SetupTwigCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $fs = new Filesystem();

        $directories = [
            'templates/components',
            'templates/home',
            'templates/event',
            'templates/auth',
            'templates/dashboard',
            'templates/admin',
            'public/css',
            'public/images',
            'src/Security',
        ];

        foreach ($directories as $dir) {
            $path = $this->projectDir . '/' . $dir;
            if (!$fs->exists($path)) {
                $fs->mkdir($path, 0755);
                $io->success("Created: $dir");
            } else {
                $io->note("Already exists: $dir");
            }
        }

        // Create placeholder SVG
        $placeholderPath = $this->projectDir . '/public/images/placeholder.svg';
        if (!$fs->exists($placeholderPath)) {
            if ($fs->exists($this->projectDir . '/public/app/placeholder.svg')) {
                $fs->copy($this->projectDir . '/public/app/placeholder.svg', $placeholderPath);
                $io->success("Copied placeholder.svg");
            }
        }

        // Create JwtCookieAuthenticator
        $authenticatorPath = $this->projectDir . '/src/Security/JwtCookieAuthenticator.php';
        if (!$fs->exists($authenticatorPath)) {
            $fs->dumpFile($authenticatorPath, $this->getAuthenticatorCode());
            $io->success("Created: JwtCookieAuthenticator.php");
        }

        $io->success('Directory structure is ready for Twig migration!');
        $io->info('Next steps:');
        $io->listing([
            'Run: php bin/console app:generate-templates',
            'Run: php bin/console cache:clear',
        ]);

        return Command::SUCCESS;
    }

    private function getAuthenticatorCode(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\UserRepository;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * Authenticator that reads JWT from a cookie for web pages.
 * The JavaScript frontend stores the JWT in localStorage and also sets it as a cookie.
 */
final class JwtCookieAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    private const COOKIE_NAME = 'auth_token';

    public function __construct(
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly UserRepository $userRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function supports(Request $request): ?bool
    {
        return $request->cookies->has(self::COOKIE_NAME);
    }

    public function authenticate(Request $request): Passport
    {
        $token = $request->cookies->get(self::COOKIE_NAME);

        if ($token === null || $token === '') {
            throw new CustomUserMessageAuthenticationException('No authentication token found');
        }

        try {
            $payload = $this->jwtManager->parse($token);
            
            if ($payload === false || !isset($payload['username'])) {
                throw new CustomUserMessageAuthenticationException('Invalid token');
            }

            $email = $payload['username'];

            return new SelfValidatingPassport(
                new UserBadge($email, fn(string $identifier) => $this->userRepository->findOneBy(['email' => $identifier]))
            );
        } catch (\Exception $e) {
            throw new CustomUserMessageAuthenticationException('Authentication failed: ' . $e->getMessage());
        }
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $response = new RedirectResponse($this->urlGenerator->generate('app_auth'));
        $response->headers->clearCookie(self::COOKIE_NAME);
        return $response;
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse($this->urlGenerator->generate('app_auth'));
    }
}
PHP;
    }
}

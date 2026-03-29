<?php
/**
 * Setup script: Creates directories and generates all Twig templates
 * Run: php setup_dirs.php
 */

$baseDir = __DIR__;

// Create directories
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
    $fullPath = $baseDir . '/' . $dir;
    if (!is_dir($fullPath)) {
        mkdir($fullPath, 0755, true);
        echo "Created: $dir\n";
    } else {
        echo "Exists: $dir\n";
    }
}

// Create JwtCookieAuthenticator
$authenticatorPath = $baseDir . '/src/Security/JwtCookieAuthenticator.php';
if (!file_exists($authenticatorPath)) {
    file_put_contents($authenticatorPath, '<?php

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
 */
final class JwtCookieAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    private const COOKIE_NAME = \'auth_token\';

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

        if ($token === null || $token === \'\') {
            throw new CustomUserMessageAuthenticationException(\'No authentication token found\');
        }

        try {
            $payload = $this->jwtManager->parse($token);
            
            if ($payload === false || !isset($payload[\'username\'])) {
                throw new CustomUserMessageAuthenticationException(\'Invalid token\');
            }

            $email = $payload[\'username\'];

            return new SelfValidatingPassport(
                new UserBadge($email, fn(string $identifier) => $this->userRepository->findOneBy([\'email\' => $identifier]))
            );
        } catch (\Exception $e) {
            throw new CustomUserMessageAuthenticationException(\'Authentication failed: \' . $e->getMessage());
        }
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $response = new RedirectResponse($this->urlGenerator->generate(\'app_auth\'));
        $response->headers->clearCookie(self::COOKIE_NAME);
        return $response;
    }

    public function start(Request $request, AuthenticationException $authException = null): Response
    {
        return new RedirectResponse($this->urlGenerator->generate(\'app_auth\'));
    }
}
');
    echo "Created: JwtCookieAuthenticator.php\n";
}

// Generate templates
$templates = [
    'templates/home/index.html.twig' => getHomeTemplate(),
    'templates/event/index.html.twig' => getEventsTemplate(),
    'templates/event/show.html.twig' => getEventShowTemplate(),
    'templates/event/_card.html.twig' => getEventCardTemplate(),
    'templates/auth/login.html.twig' => getAuthTemplate(),
    'templates/dashboard/index.html.twig' => getDashboardTemplate(),
    'templates/admin/events.html.twig' => getAdminEventsTemplate(),
    'templates/admin/reservations.html.twig' => getAdminReservationsTemplate(),
];

foreach ($templates as $path => $content) {
    $fullPath = $baseDir . '/' . $path;
    file_put_contents($fullPath, $content);
    echo "Created: $path\n";
}

echo "\n✓ Setup complete! All templates generated.\n";

// Template functions
function getHomeTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}EventHub - Discover & Reserve Events{% endblock %}

{% block body %}
<main class="flex-1">
    {# Hero Section #}
    <section class="py-20 px-4 text-center border-b border-border">
        <div class="max-w-3xl mx-auto">
            <h1 class="font-display text-5xl md:text-6xl text-text mb-6">
                Discover & Reserve
                <span class="text-accent block mt-2">Unforgettable Events</span>
            </h1>
            <p class="text-text-muted text-lg mb-8 max-w-xl mx-auto">
                Find the perfect event, reserve your spot instantly with passwordless authentication,
                and create memories that last.
            </p>
            <div class="flex gap-4 justify-center flex-wrap">
                <a href="{{ path(\'app_events\') }}" class="btn btn-primary">Browse Events</a>
                {% if not app.user %}
                    <a href="{{ path(\'app_auth\') }}" class="btn btn-secondary">Get Started</a>
                {% endif %}
            </div>
        </div>
    </section>

    {# Sign in banner #}
    {% if not app.user %}
        <section class="bg-accent\/10 border-b border-accent\/20 py-4 px-4">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-4 flex-wrap text-center">
                <svg class="icon text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <span class="text-accent font-medium">Sign in with passkey</span>
                <span class="text-text-muted">—</span>
                <span class="text-text-muted">No passwords needed! Use your fingerprint or face to sign in.</span>
                <a href="{{ path(\'app_auth\') }}" class="btn btn-primary text-sm px-4 py-2">Get Started</a>
            </div>
        </section>
    {% endif %}

    {# Featured Events #}
    <section class="py-16 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="text-center mb-12">
                <h2 class="font-display text-3xl text-text mb-4">Featured Events</h2>
                <p class="text-text-muted">Don\'t miss these upcoming experiences</p>
            </div>

            {% if events|length > 0 %}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {% for event in events %}
                        {% include \'event/_card.html.twig\' with {\'event\': event} %}
                    {% endfor %}
                </div>
                <div class="text-center mt-8">
                    <a href="{{ path(\'app_events\') }}" class="btn btn-secondary">View All Events</a>
                </div>
            {% else %}
                <div class="text-center py-12">
                    <svg class="icon-xl text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <p class="text-text-muted">No events available at the moment.</p>
                </div>
            {% endif %}
        </div>
    </section>

    {# Features #}
    <section class="py-16 px-4 border-t border-border">
        <div class="max-w-5xl mx-auto">
            <h2 class="font-display text-3xl text-text text-center mb-12">Why Choose EventHub?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="w-16 h-16 bg-accent\/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="icon-lg text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Passwordless Login</h3>
                    <p class="text-text-muted text-sm">Secure authentication using passkeys. No passwords to remember.</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-accent\/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="icon-lg text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Instant Booking</h3>
                    <p class="text-text-muted text-sm">Reserve your spot in seconds. Real-time availability updates.</p>
                </div>
                <div class="text-center">
                    <div class="w-16 h-16 bg-accent\/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="icon-lg text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="font-semibold text-lg mb-2">Secure & Private</h3>
                    <p class="text-text-muted text-sm">Your data is protected. We never share your information.</p>
                </div>
            </div>
        </div>
    </section>
</main>
{% endblock %}
';
}

function getEventsTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}Events - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="mb-8">
            <h1 class="font-display text-4xl text-text mb-2">Upcoming Events</h1>
            <p class="text-text-muted">Browse and reserve your spot at amazing events</p>
        </div>

        {# Search Form #}
        <form method="get" action="{{ path(\'app_events\') }}" class="mb-8">
            <div class="flex gap-4 flex-col md:flex-row md:items-center">
                <div class="flex-1">
                    <input type="text" name="q" value="{{ searchQuery }}" 
                           placeholder="Search events by name, location..." class="input">
                </div>
                <button type="submit" class="btn btn-primary">
                    <svg class="icon mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    Search
                </button>
                {% if searchQuery %}
                    <a href="{{ path(\'app_events\') }}" class="btn btn-ghost">Clear</a>
                {% endif %}
            </div>
        </form>

        {% if events|length > 0 %}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {% for event in events %}
                    {% include \'event/_card.html.twig\' with {\'event\': event} %}
                {% endfor %}
            </div>
        {% else %}
            <div class="text-center py-16">
                <svg class="icon-xl text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="text-lg font-medium text-text mb-2">No events found</h3>
                <p class="text-text-muted mb-4">
                    {% if searchQuery %}
                        No events match your search "{{ searchQuery }}".
                    {% else %}
                        There are no upcoming events at the moment.
                    {% endif %}
                </p>
                {% if searchQuery %}
                    <a href="{{ path(\'app_events\') }}" class="btn btn-secondary">View All Events</a>
                {% endif %}
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
';
}

function getEventShowTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}{{ event.title }} - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-5xl mx-auto">
        {# Back Link #}
        <a href="{{ path(\'app_events\') }}" class="inline-flex items-center gap-2 text-text-muted hover:text-text mb-6 transition-colors">
            <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Events
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {# Event Details #}
            <div class="lg:col-span-2">
                {# Event Image #}
                <div class="rounded-xl overflow-hidden mb-6 h-80 bg-surface">
                    {% if event.image %}
                        <img src="{{ event.image }}" alt="{{ event.title }}" class="w-full h-full object-cover">
                    {% else %}
                        <div class="w-full h-full flex items-center justify-center bg-surface-light">
                            <svg class="icon-xl text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    {% endif %}
                </div>

                <h1 class="font-display text-4xl text-text mb-4">{{ event.title }}</h1>

                <div class="flex flex-wrap gap-4 mb-6 text-text-muted">
                    <div class="flex items-center gap-2">
                        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>{{ event.date|date(\'l, F d, Y\') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>{{ event.date|date(\'g:i A\') }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>{{ event.location }}</span>
                    </div>
                </div>

                <div class="prose text-text-muted whitespace-pre-wrap">{{ event.description }}</div>
            </div>

            {# Reservation Sidebar #}
            <div class="lg:col-span-1">
                <div class="card p-6 sticky top-20">
                    {% set remaining = event.remainingSeats %}
                    {% set total = event.seats %}
                    {% set percentage = total > 0 ? ((total - remaining) / total * 100) : 100 %}

                    <div class="mb-4">
                        <div class="flex justify-between text-sm mb-2">
                            <span class="text-text-muted">Availability</span>
                            <span class="{% if remaining <= 0 %}text-red-400{% elseif percentage >= 80 %}text-orange-400{% else %}text-green-500{% endif %}">
                                {{ remaining }} / {{ total }} seats
                            </span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-bar-fill {% if remaining <= 0 %}red{% elseif percentage >= 80 %}orange{% else %}accent{% endif %}" 
                                 style="width: {{ percentage }}%"></div>
                        </div>
                    </div>

                    {% if remaining > 0 %}
                        {% if app.user %}
                            {% if userReservation %}
                                <div class="alert alert-success mb-4">
                                    <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>You have a reservation!</span>
                                </div>
                                <form method="post" action="{{ path(\'app_reservation_cancel\', {\'id\': userReservation.id}) }}">
                                    <input type="hidden" name="_token" value="{{ csrf_token(\'cancel_reservation_\' ~ userReservation.id) }}">
                                    <button type="submit" class="btn btn-danger w-full" onclick="return confirm(\'Are you sure you want to cancel?\')">
                                        Cancel Reservation
                                    </button>
                                </form>
                            {% else %}
                                <form method="post" action="{{ path(\'app_reservation_create\') }}" id="reservation-form">
                                    <input type="hidden" name="_token" value="{{ csrf_token(\'create_reservation\') }}">
                                    <input type="hidden" name="event_id" value="{{ event.id }}">
                                    
                                    <div class="mb-4">
                                        <label for="name">Full Name</label>
                                        <input type="text" name="name" id="name" class="input" required 
                                               value="{{ app.user.email|split(\'@\')|first|replace({\'.\': \' \'})|title }}">
                                    </div>
                                    <div class="mb-4">
                                        <label for="email">Email</label>
                                        <input type="email" name="email" id="email" class="input" required 
                                               value="{{ app.user.email }}">
                                    </div>
                                    <div class="mb-4">
                                        <label for="phone">Phone (optional)</label>
                                        <input type="tel" name="phone" id="phone" class="input">
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary w-full">
                                        Reserve My Spot
                                    </button>
                                </form>
                            {% endif %}
                        {% else %}
                            <p class="text-text-muted text-sm mb-4">Sign in to reserve your spot</p>
                            <a href="{{ path(\'app_auth\') }}" class="btn btn-primary w-full">Sign In to Reserve</a>
                        {% endif %}
                    {% else %}
                        <div class="text-center py-4">
                            <span class="badge badge-red text-lg px-4 py-2">Sold Out</span>
                            <p class="text-text-muted text-sm mt-2">This event is fully booked</p>
                        </div>
                    {% endif %}
                </div>
            </div>
        </div>
    </div>
</main>
{% endblock %}
';
}

function getEventCardTemplate(): string {
    return '{# Event Card Component #}
<article class="card group">
    <a href="{{ path(\'app_event_show\', {\'id\': event.id}) }}" class="block">
        <div class="relative h-48 overflow-hidden">
            {% if event.image %}
                <img src="{{ event.image }}" alt="{{ event.title }}" class="w-full h-full object-cover transition-all group-hover:scale-105">
            {% else %}
                <div class="w-full h-full bg-surface-light flex items-center justify-center">
                    <svg class="icon-xl text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            {% endif %}

            {% set remaining = event.remainingSeats %}
            {% set total = event.seats %}
            {% set percentage = total > 0 ? ((total - remaining) / total * 100) : 100 %}
            
            <div class="absolute top-3 right-3">
                {% if remaining <= 0 %}
                    <span class="badge badge-red">Sold Out</span>
                {% elseif percentage >= 80 %}
                    <span class="badge badge-orange">{{ remaining }} left</span>
                {% else %}
                    <span class="badge badge-accent">Available</span>
                {% endif %}
            </div>
        </div>

        <div class="p-4">
            <h3 class="font-semibold text-lg text-text mb-2 line-clamp-1 group-hover:text-accent transition-colors">
                {{ event.title }}
            </h3>

            <div class="flex items-center gap-2 text-text-muted text-sm mb-2">
                <svg class="icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>{{ event.date|date(\'M d, Y \\\\a\\\\t g:i A\') }}</span>
            </div>

            <div class="flex items-center gap-2 text-text-muted text-sm mb-4">
                <svg class="icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{{ event.location }}</span>
            </div>

            <div class="mb-2">
                <div class="flex justify-between text-xs text-text-muted mb-1">
                    <span>{{ total - remaining }} / {{ total }} reserved</span>
                    <span>{{ percentage|round }}%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-bar-fill {% if remaining <= 0 %}red{% elseif percentage >= 80 %}orange{% else %}accent{% endif %}" 
                         style="width: {{ percentage }}%"></div>
                </div>
            </div>
        </div>
    </a>
</article>
';
}

function getAuthTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}Sign In - EventHub{% endblock %}

{% block body %}
<main class="flex-1 flex items-center justify-center py-12 px-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="font-display text-3xl text-text mb-2">Welcome to EventHub</h1>
            <p class="text-text-muted">Sign in with your passkey — no password needed!</p>
        </div>

        <div class="card p-6">
            {# Auth Toggle #}
            <div class="auth-toggle">
                <button type="button" class="auth-toggle-btn active" id="login-tab">Sign In</button>
                <button type="button" class="auth-toggle-btn" id="register-tab">Register</button>
            </div>

            {# Status Messages #}
            <div id="auth-status" class="hidden mb-4"></div>

            {# Login Form #}
            <div id="login-form">
                <div class="mb-4">
                    <label for="login-email">Email Address</label>
                    <input type="email" id="login-email" class="input" placeholder="you@example.com" required>
                </div>
                <button type="button" id="login-btn" class="btn btn-primary w-full">
                    <svg class="icon mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    Sign in with Passkey
                </button>
            </div>

            {# Register Form #}
            <div id="register-form" class="hidden">
                <div class="mb-4">
                    <label for="register-email">Email Address</label>
                    <input type="email" id="register-email" class="input" placeholder="you@example.com" required>
                </div>
                <button type="button" id="register-btn" class="btn btn-primary w-full">
                    <svg class="icon mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                    </svg>
                    Create Account with Passkey
                </button>
            </div>

            <div class="mt-6 text-center text-text-muted text-sm">
                <p>Your passkey is stored securely on your device.</p>
                <p class="mt-1">Works with fingerprint, face recognition, or security keys.</p>
            </div>
        </div>
    </div>
</main>
{% endblock %}

{% block javascripts %}
<script src="{{ asset(\'js/auth.js\') }}"></script>
<script>
document.addEventListener(\'DOMContentLoaded\', function() {
    const loginTab = document.getElementById(\'login-tab\');
    const registerTab = document.getElementById(\'register-tab\');
    const loginForm = document.getElementById(\'login-form\');
    const registerForm = document.getElementById(\'register-form\');
    const statusDiv = document.getElementById(\'auth-status\');

    loginTab.addEventListener(\'click\', () => {
        loginTab.classList.add(\'active\');
        registerTab.classList.remove(\'active\');
        loginForm.classList.remove(\'hidden\');
        registerForm.classList.add(\'hidden\');
        statusDiv.classList.add(\'hidden\');
    });

    registerTab.addEventListener(\'click\', () => {
        registerTab.classList.add(\'active\');
        loginTab.classList.remove(\'active\');
        registerForm.classList.remove(\'hidden\');
        loginForm.classList.add(\'hidden\');
        statusDiv.classList.add(\'hidden\');
    });

    function showStatus(message, type) {
        statusDiv.className = `alert alert-${type}`;
        statusDiv.textContent = message;
        statusDiv.classList.remove(\'hidden\');
    }

    document.getElementById(\'login-btn\').addEventListener(\'click\', async () => {
        const email = document.getElementById(\'login-email\').value;
        if (!email) {
            showStatus(\'Please enter your email address\', \'error\');
            return;
        }
        try {
            showStatus(\'Authenticating...\', \'info\');
            await loginWithPasskey(email);
            showStatus(\'Login successful! Redirecting...\', \'success\');
            setTimeout(() => window.location.href = \'{{ path(\'app_dashboard\') }}\', 1000);
        } catch (error) {
            showStatus(error.message || \'Login failed\', \'error\');
        }
    });

    document.getElementById(\'register-btn\').addEventListener(\'click\', async () => {
        const email = document.getElementById(\'register-email\').value;
        if (!email) {
            showStatus(\'Please enter your email address\', \'error\');
            return;
        }
        try {
            showStatus(\'Creating account...\', \'info\');
            await registerPasskey(email);
            showStatus(\'Account created! Redirecting...\', \'success\');
            setTimeout(() => window.location.href = \'{{ path(\'app_dashboard\') }}\', 1000);
        } catch (error) {
            showStatus(error.message || \'Registration failed\', \'error\');
        }
    });
});
</script>
{% endblock %}
';
}

function getDashboardTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}My Reservations - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-5xl mx-auto">
        <div class="mb-8">
            <h1 class="font-display text-4xl text-text mb-2">My Reservations</h1>
            <p class="text-text-muted">Welcome back, {{ app.user.email }}</p>
        </div>

        {% if reservations|length > 0 %}
            <div class="grid gap-4">
                {% for reservation in reservations %}
                    {% set event = reservation.event %}
                    {% set isPast = event.date < date() %}
                    
                    <div class="card p-4 flex flex-col md:flex-row gap-4 {% if isPast %}opacity-75{% endif %}">
                        <div class="md:w-80 h-48 md:h-auto rounded-lg overflow-hidden flex-shrink-0">
                            {% if event.image %}
                                <img src="{{ event.image }}" alt="{{ event.title }}" class="w-full h-full object-cover">
                            {% else %}
                                <div class="w-full h-full bg-surface-light flex items-center justify-center">
                                    <svg class="icon-xl text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                </div>
                            {% endif %}
                        </div>

                        <div class="flex-1">
                            <div class="flex items-start justify-between mb-2">
                                <h3 class="font-semibold text-lg text-text">{{ event.title }}</h3>
                                {% if isPast %}
                                    <span class="badge" style="background: var(--color-surface-light); color: var(--color-text-muted);">Past</span>
                                {% else %}
                                    <span class="badge badge-accent">Upcoming</span>
                                {% endif %}
                            </div>

                            <div class="flex flex-wrap gap-4 text-text-muted text-sm mb-4">
                                <div class="flex items-center gap-2">
                                    <svg class="icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ event.date|date(\'M d, Y\') }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ event.date|date(\'g:i A\') }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <svg class="icon-sm" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ event.location }}</span>
                                </div>
                            </div>

                            <div class="text-text-muted text-sm mb-4">
                                <p><strong>Booked as:</strong> {{ reservation.name }} ({{ reservation.email }})</p>
                                {% if reservation.phone %}
                                    <p><strong>Phone:</strong> {{ reservation.phone }}</p>
                                {% endif %}
                            </div>

                            <div class="flex gap-3">
                                <a href="{{ path(\'app_event_show\', {\'id\': event.id}) }}" class="btn btn-secondary text-sm px-4 py-2">
                                    View Event
                                </a>
                                {% if not isPast %}
                                    <form method="post" action="{{ path(\'app_reservation_cancel\', {\'id\': reservation.id}) }}" class="inline">
                                        <input type="hidden" name="_token" value="{{ csrf_token(\'cancel_reservation_\' ~ reservation.id) }}">
                                        <button type="submit" class="btn btn-ghost text-sm px-4 py-2 text-red-400 hover:bg-red-600 hover:text-white" 
                                                onclick="return confirm(\'Are you sure you want to cancel this reservation?\')">
                                            Cancel
                                        </button>
                                    </form>
                                {% endif %}
                            </div>
                        </div>
                    </div>
                {% endfor %}
            </div>
        {% else %}
            <div class="text-center py-16">
                <svg class="icon-xl text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <h3 class="text-lg font-medium text-text mb-2">No reservations yet</h3>
                <p class="text-text-muted mb-4">Browse events and make your first reservation!</p>
                <a href="{{ path(\'app_events\') }}" class="btn btn-primary">Browse Events</a>
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
';
}

function getAdminEventsTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}Admin - Events{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <div>
                <h1 class="font-display text-4xl text-text mb-2">Event Management</h1>
                <p class="text-text-muted">Manage all events and reservations</p>
            </div>
        </div>

        {# Tabs #}
        <div class="tabs">
            <a href="{{ path(\'app_admin_events\') }}" class="tab active">Events</a>
        </div>

        {% if events|length > 0 %}
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Date</th>
                                <th>Location</th>
                                <th>Capacity</th>
                                <th>Reservations</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {% for event in events %}
                                {% set remaining = event.remainingSeats %}
                                {% set total = event.seats %}
                                {% set booked = total - remaining %}
                                {% set percentage = total > 0 ? (booked / total * 100) : 0 %}
                                
                                <tr>
                                    <td>
                                        <div class="font-medium text-text">{{ event.title }}</div>
                                    </td>
                                    <td class="text-text-muted">{{ event.date|date(\'M d, Y g:i A\') }}</td>
                                    <td class="text-text-muted">{{ event.location }}</td>
                                    <td>
                                        <div class="w-32">
                                            <div class="flex justify-between text-xs text-text-muted mb-1">
                                                <span>{{ booked }}/{{ total }}</span>
                                                <span>{{ percentage|round }}%</span>
                                            </div>
                                            <div class="progress-bar">
                                                <div class="progress-bar-fill {% if remaining <= 0 %}red{% elseif percentage >= 80 %}orange{% else %}accent{% endif %}" 
                                                     style="width: {{ percentage }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-accent">{{ booked }}</span>
                                    </td>
                                    <td>
                                        <a href="{{ path(\'app_admin_event_reservations\', {\'id\': event.id}) }}" 
                                           class="btn btn-ghost text-sm px-3 py-1">
                                            View Reservations
                                        </a>
                                    </td>
                                </tr>
                            {% endfor %}
                        </tbody>
                    </table>
                </div>
            </div>
        {% else %}
            <div class="text-center py-16">
                <svg class="icon-xl text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="text-lg font-medium text-text mb-2">No events</h3>
                <p class="text-text-muted">Create events via the API to get started.</p>
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
';
}

function getAdminReservationsTemplate(): string {
    return '{% extends \'base.html.twig\' %}

{% block title %}Reservations - {{ event.title }}{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-5xl mx-auto">
        <a href="{{ path(\'app_admin_events\') }}" class="inline-flex items-center gap-2 text-text-muted hover:text-text mb-6 transition-colors">
            <svg class="icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Events
        </a>

        <div class="mb-8">
            <h1 class="font-display text-4xl text-text mb-2">{{ event.title }}</h1>
            <div class="flex flex-wrap gap-4 text-text-muted">
                <span>{{ event.date|date(\'M d, Y g:i A\') }}</span>
                <span>•</span>
                <span>{{ event.location }}</span>
                <span>•</span>
                <span>{{ reservations|length }} / {{ event.seats }} reserved</span>
            </div>
        </div>

        {% if reservations|length > 0 %}
            <div class="card overflow-hidden">
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Reserved At</th>
                            </tr>
                        </thead>
                        <tbody>
                            {% for reservation in reservations %}
                                <tr>
                                    <td class="font-medium text-text">{{ reservation.name }}</td>
                                    <td class="text-text-muted">{{ reservation.email }}</td>
                                    <td class="text-text-muted">{{ reservation.phone ?: \'-\' }}</td>
                                    <td class="text-text-muted">{{ reservation.createdAt|date(\'M d, Y g:i A\') }}</td>
                                </tr>
                            {% endfor %}
                        </tbody>
                    </table>
                </div>
            </div>
        {% else %}
            <div class="text-center py-16">
                <svg class="icon-xl text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <h3 class="text-lg font-medium text-text mb-2">No reservations yet</h3>
                <p class="text-text-muted">This event has no reservations.</p>
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
';
}

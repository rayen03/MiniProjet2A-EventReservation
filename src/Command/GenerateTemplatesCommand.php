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
    name: 'app:generate-templates',
    description: 'Generates all Twig templates for the frontend migration',
)]
final class GenerateTemplatesCommand extends Command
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

        $templates = $this->getTemplates();

        foreach ($templates as $path => $content) {
            $fullPath = $this->projectDir . '/templates/' . $path;
            $dir = dirname($fullPath);
            
            if (!$fs->exists($dir)) {
                $fs->mkdir($dir, 0755);
            }
            
            $fs->dumpFile($fullPath, $content);
            $io->success("Created: templates/$path");
        }

        $io->success('All templates generated successfully!');

        return Command::SUCCESS;
    }

    private function getTemplates(): array
    {
        return [
            'home/index.html.twig' => $this->getHomeTemplate(),
            'event/index.html.twig' => $this->getEventsTemplate(),
            'event/show.html.twig' => $this->getEventShowTemplate(),
            'event/_card.html.twig' => $this->getEventCardTemplate(),
            'auth/login.html.twig' => $this->getAuthTemplate(),
            'dashboard/index.html.twig' => $this->getDashboardTemplate(),
            'admin/events.html.twig' => $this->getAdminEventsTemplate(),
            'admin/reservations.html.twig' => $this->getAdminReservationsTemplate(),
        ];
    }

    private function getHomeTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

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
                <a href="{{ path('app_events') }}" class="btn btn-primary">
                    Browse Events
                </a>
                {% if not app.user %}
                    <a href="{{ path('app_auth') }}" class="btn btn-secondary">
                        Get Started
                    </a>
                {% endif %}
            </div>
        </div>
    </section>

    {# Sign in banner for non-authenticated users #}
    {% if not app.user %}
        <section class="bg-accent/10 border-b border-accent/20 py-4 px-4">
            <div class="max-w-7xl mx-auto flex items-center justify-center gap-4 flex-wrap text-center">
                <span class="text-accent">
                    Sign in to reserve your spot at upcoming events
                </span>
                <a href="{{ path('app_auth') }}" class="btn btn-primary text-sm py-2 px-4">
                    Sign In Now
                </a>
            </div>
        </section>
    {% endif %}

    {# Featured Events #}
    <section class="py-16 px-4">
        <div class="max-w-7xl mx-auto">
            <div class="flex items-center justify-between mb-8">
                <h2 class="font-display text-3xl text-text">Upcoming Events</h2>
                <a href="{{ path('app_events') }}" class="text-accent transition-colors flex items-center gap-1">
                    View all
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            {% if events|length > 0 %}
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    {% for event in events %}
                        {% include 'event/_card.html.twig' with {event: event} %}
                    {% endfor %}
                </div>
            {% else %}
                <div class="text-center py-12 bg-surface rounded-xl border border-border">
                    <p class="text-text-muted">No upcoming events at the moment.</p>
                    <p class="text-text-muted text-sm mt-2">Check back soon for new events!</p>
                </div>
            {% endif %}
        </div>
    </section>

    {# Features Section #}
    <section class="py-16 px-4 bg-surface border-t border-border">
        <div class="max-w-7xl mx-auto">
            <h2 class="font-display text-3xl text-text text-center mb-12">
                Why Choose EventHub?
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <h3 class="font-display text-xl text-text mb-2">Passwordless Login</h3>
                    <p class="text-text-muted">
                        Secure authentication with passkeys. No passwords to remember or type.
                    </p>
                </div>
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h3 class="font-display text-xl text-text mb-2">Instant Reservations</h3>
                    <p class="text-text-muted">
                        Reserve your spot in seconds. No complicated checkout process.
                    </p>
                </div>
                <div class="text-center p-6">
                    <div class="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="font-display text-xl text-text mb-2">Confirmed Instantly</h3>
                    <p class="text-text-muted">
                        Get immediate confirmation and manage your reservations anytime.
                    </p>
                </div>
            </div>
        </div>
    </section>
</main>
{% endblock %}
TWIG;
    }

    private function getEventsTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}All Events - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <h1 class="font-display text-4xl text-text">All Events</h1>

            <form method="get" class="relative w-full md:w-80">
                <input
                    type="search"
                    name="q"
                    placeholder="Search by title or location..."
                    class="input pl-10"
                    value="{{ search }}"
                    aria-label="Search events"
                >
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </form>
        </div>

        {% if events|length > 0 %}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                {% for event in events %}
                    {% include 'event/_card.html.twig' with {event: event} %}
                {% endfor %}
            </div>
        {% elseif search %}
            <div class="text-center py-16 bg-surface rounded-xl border border-border">
                <svg class="w-16 h-16 text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <p class="text-text-muted">No events found matching "{{ search }}"</p>
                <a href="{{ path('app_events') }}" class="text-accent mt-4 inline-block">
                    Clear search
                </a>
            </div>
        {% else %}
            <div class="text-center py-16 bg-surface rounded-xl border border-border">
                <p class="text-text-muted">No events available at the moment.</p>
                <p class="text-text-muted text-sm mt-2">Check back soon for new events!</p>
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
TWIG;
    }

    private function getEventShowTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}{{ event.title }} - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-4xl mx-auto">
        <a href="{{ path('app_events') }}" class="inline-flex items-center gap-2 text-text-muted mb-6 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Events
        </a>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2">
                <img
                    src="{{ event.image ?: asset('app/placeholder.svg') }}"
                    alt="{{ event.title }}"
                    class="w-full h-80 object-cover rounded-xl mb-6"
                    onerror="this.src='{{ asset('app/placeholder.svg') }}'"
                >

                <h1 class="font-display text-4xl text-text mb-4">{{ event.title }}</h1>

                <div class="flex flex-wrap gap-4 mb-6">
                    <div class="flex items-center gap-2 text-text-muted">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span>{{ event.date|date('l, F j, Y \\a\\t g:i A') }}</span>
                    </div>

                    <div class="flex items-center gap-2 text-text-muted">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>{{ event.location }}</span>
                    </div>
                </div>

                <div class="prose prose-invert max-w-none">
                    <p class="text-text-muted whitespace-pre-wrap">{{ event.description }}</p>
                </div>
            </div>

            <div class="lg:col-span-1">
                <div class="bg-surface border border-border rounded-xl p-6 sticky top-24">
                    {% set remaining = event.remainingSeats %}
                    {% set total = event.seats %}
                    {% set percentage = ((total - remaining) / total) * 100 %}
                    
                    <div class="mb-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-text-muted">Available seats</span>
                            <span class="font-medium {% if remaining == 0 %}text-red-400{% elseif remaining <= 10 %}text-orange-400{% else %}text-accent{% endif %}">
                                {{ remaining }} / {{ total }}
                            </span>
                        </div>
                        <div class="progress-bar">
                            <div 
                                class="progress-bar-fill {% if remaining == 0 %}red{% elseif remaining <= 10 %}orange{% else %}accent{% endif %}"
                                style="width: {{ percentage }}%"
                            ></div>
                        </div>
                    </div>

                    {% if not app.user %}
                        <div class="bg-surface-light border border-border rounded-lg p-6 text-center">
                            <p class="text-text-muted mb-4">Sign in to reserve your spot</p>
                            <a href="{{ path('app_auth') }}" class="btn btn-primary">
                                Sign In
                            </a>
                        </div>
                    {% elseif remaining == 0 %}
                        <div class="bg-surface-light border border-border rounded-lg p-6 text-center">
                            <p class="text-red-400">This event is fully booked</p>
                        </div>
                    {% else %}
                        <form action="{{ path('app_reservation_create') }}" method="post" class="space-y-4">
                            <input type="hidden" name="_token" value="{{ csrf_token('reservation') }}">
                            <input type="hidden" name="event_id" value="{{ event.id }}">
                            
                            <div>
                                <label for="name">Full Name</label>
                                <input type="text" id="name" name="name" required class="input">
                            </div>

                            <div>
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" required class="input" value="{{ app.user.email }}">
                            </div>

                            <div>
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" required class="input">
                            </div>

                            <button type="submit" class="btn btn-primary w-full">
                                Reserve My Spot
                            </button>
                        </form>
                    {% endif %}
                </div>
            </div>
        </div>
    </div>
</main>
{% endblock %}
TWIG;
    }

    private function getEventCardTemplate(): string
    {
        return <<<'TWIG'
{# Event Card Partial #}
{% set remaining_seats = event.remainingSeats %}
{% set is_sold_out = remaining_seats == 0 %}

{% if is_sold_out %}
    {% set badge_class = 'badge-red' %}
    {% set badge_text = 'Fully Booked' %}
{% elseif remaining_seats <= 10 %}
    {% set badge_class = 'badge-orange' %}
    {% set badge_text = remaining_seats ~ ' left' %}
{% else %}
    {% set badge_class = 'badge-accent' %}
    {% set badge_text = remaining_seats ~ ' seats' %}
{% endif %}

<a href="{{ path('app_event_show', {id: event.id}) }}" class="card block {{ is_sold_out ? 'opacity-75' : '' }}">
    <div class="relative">
        <img 
            src="{{ event.image ?: asset('app/placeholder.svg') }}" 
            alt="{{ event.title }}" 
            class="w-full h-48 object-cover"
            onerror="this.src='{{ asset('app/placeholder.svg') }}'"
        >
        <span class="badge {{ badge_class }} absolute top-3 right-3">
            {{ badge_text }}
        </span>
    </div>
    <div class="p-4">
        <h3 class="font-display text-lg text-text mb-2 line-clamp-1">{{ event.title }}</h3>
        <p class="text-text-muted text-sm mb-2">
            {{ event.date|date('D, M j, Y \\a\\t g:i A') }}
        </p>
        <p class="text-text-muted text-sm flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span class="line-clamp-1">{{ event.location }}</span>
        </p>
    </div>
</a>
TWIG;
    }

    private function getAuthTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}Sign In - EventHub{% endblock %}

{% block body %}
<main class="flex-1 flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <div class="text-center mb-8">
            <h1 class="font-display text-4xl text-accent mb-2">EventHub</h1>
            <p class="text-text-muted" id="auth-subtitle">Sign in with your passkey</p>
        </div>

        <div class="bg-surface border border-border rounded-xl p-8">
            {# Mode Toggle #}
            <div class="auth-toggle">
                <button type="button" class="auth-toggle-btn active" id="login-tab" onclick="switchMode('login')">
                    Sign In
                </button>
                <button type="button" class="auth-toggle-btn" id="register-tab" onclick="switchMode('register')">
                    Register
                </button>
            </div>

            {# Browser Support Check #}
            <div id="unsupported-browser" class="hidden text-center">
                <div class="text-red-400 mb-4">
                    <svg class="w-16 h-16 mx-auto" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <h2 class="font-display text-2xl mb-4">Browser Not Supported</h2>
                <p class="text-text-muted">
                    Your browser does not support passkeys (WebAuthn). Please use a modern browser like
                    Chrome, Firefox, Safari, or Edge.
                </p>
            </div>

            {# Login Form #}
            <div id="login-form">
                <p class="text-text-muted text-sm text-center mb-4">
                    Click below to authenticate using your registered passkey
                </p>
                <button type="button" onclick="handleLogin()" id="login-btn" class="btn btn-primary w-full flex items-center justify-center gap-2">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                    Login with Passkey
                </button>
            </div>

            {# Register Form #}
            <div id="register-form" class="hidden">
                <form onsubmit="handleRegister(event)" class="space-y-4">
                    <div>
                        <label for="email">Email Address</label>
                        <input type="email" id="email" required class="input" placeholder="you@example.com">
                    </div>

                    <div>
                        <label for="displayName">Display Name <span class="opacity-50">(optional)</span></label>
                        <input type="text" id="displayName" class="input" placeholder="John Doe">
                    </div>

                    <button type="submit" id="register-btn" class="btn btn-primary w-full flex items-center justify-center gap-2">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                        Create Account with Passkey
                    </button>
                </form>
            </div>

            <p class="text-text-muted text-xs text-center mt-6">
                Passkeys are secure and passwordless. Your device will prompt you to verify with
                biometrics or a PIN.
            </p>
        </div>
    </div>
</main>
{% endblock %}

{% block javascripts %}
<script type="module">
import { registerPasskey, loginWithPasskey } from '/js/auth.js';

window.switchMode = function(mode) {
    const loginTab = document.getElementById('login-tab');
    const registerTab = document.getElementById('register-tab');
    const loginForm = document.getElementById('login-form');
    const registerForm = document.getElementById('register-form');
    const subtitle = document.getElementById('auth-subtitle');

    if (mode === 'login') {
        loginTab.classList.add('active');
        registerTab.classList.remove('active');
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
        subtitle.textContent = 'Sign in with your passkey';
    } else {
        loginTab.classList.remove('active');
        registerTab.classList.add('active');
        loginForm.classList.add('hidden');
        registerForm.classList.remove('hidden');
        subtitle.textContent = 'Create your account';
    }
};

window.handleLogin = async function() {
    const btn = document.getElementById('login-btn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span>';

    try {
        await loginWithPasskey();
        window.location.href = '{{ path('app_dashboard') }}';
    } catch (error) {
        alert(error.message);
        btn.disabled = false;
        btn.innerHTML = '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg> Login with Passkey';
    }
};

window.handleRegister = async function(e) {
    e.preventDefault();
    const email = document.getElementById('email').value;
    const displayName = document.getElementById('displayName').value;
    const btn = document.getElementById('register-btn');
    
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner"></span>';

    try {
        await registerPasskey(email, displayName || undefined);
        window.location.href = '{{ path('app_dashboard') }}';
    } catch (error) {
        alert(error.message);
        btn.disabled = false;
        btn.innerHTML = '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg> Create Account with Passkey';
    }
};

// Check WebAuthn support
if (typeof window.PublicKeyCredential === 'undefined') {
    document.getElementById('login-form').classList.add('hidden');
    document.getElementById('register-form').classList.add('hidden');
    document.getElementById('unsupported-browser').classList.remove('hidden');
    document.querySelector('.auth-toggle').classList.add('hidden');
}
</script>
{% endblock %}
TWIG;
    }

    private function getDashboardTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}My Reservations - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-5xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="font-display text-4xl text-text mb-2">My Reservations</h1>
                <p class="text-text-muted">
                    Logged in as <span class="text-accent">{{ app.user.email }}</span>
                </p>
            </div>
            <a href="{{ path('app_logout') }}" class="btn btn-ghost">
                <svg class="w-5 h-5 mr-2 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Logout
            </a>
        </div>

        {% if reservations|length > 0 %}
            <div class="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-surface-light">
                        <tr>
                            <th>Event</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Booked</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {% for reservation in reservations %}
                            <tr>
                                <td>
                                    <a href="{{ path('app_event_show', {id: reservation.event.id}) }}" class="text-accent">
                                        {{ reservation.event.title }}
                                    </a>
                                </td>
                                <td class="text-text">{{ reservation.name }}</td>
                                <td class="text-text-muted">{{ reservation.phone }}</td>
                                <td class="text-text-muted">
                                    {{ reservation.createdAt|date('D, M j \\a\\t g:i A') }}
                                </td>
                                <td>
                                    <form action="{{ path('app_reservation_cancel', {id: reservation.id}) }}" method="post" style="display: inline;">
                                        <input type="hidden" name="_token" value="{{ csrf_token('cancel_reservation') }}">
                                        <button type="submit" class="text-red-400 text-sm" onclick="return confirm('Cancel this reservation?')">
                                            Cancel
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        {% endfor %}
                    </tbody>
                </table>
            </div>
        {% else %}
            <div class="text-center py-16 bg-surface rounded-xl border border-border">
                <svg class="w-16 h-16 text-text-muted mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <p class="text-text-muted mb-4">You haven't made any reservations yet.</p>
                <a href="{{ path('app_events') }}" class="btn btn-primary">
                    Browse Events
                </a>
            </div>
        {% endif %}
    </div>
</main>
{% endblock %}
TWIG;
    }

    private function getAdminEventsTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}Admin - Events - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <h1 class="font-display text-4xl text-text mb-8">Admin Dashboard</h1>

        <div class="tabs">
            <a href="{{ path('app_admin_events') }}" class="tab active">Events</a>
        </div>

        <div class="flex justify-end mb-6">
            <a href="{{ path('app_admin_events') }}?action=create" class="btn btn-primary">
                <svg class="w-5 h-5 mr-2 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Create Event
            </a>
        </div>

        <div class="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
            <table class="w-full">
                <thead class="bg-surface-light">
                    <tr>
                        <th>Title</th>
                        <th>Date</th>
                        <th>Location</th>
                        <th>Seats</th>
                        <th>Remaining</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {% if events|length > 0 %}
                        {% for event in events %}
                            <tr>
                                <td class="text-text font-medium">{{ event.title }}</td>
                                <td class="text-text-muted">{{ event.date|date('M j, Y g:i A') }}</td>
                                <td class="text-text-muted">{{ event.location }}</td>
                                <td class="text-text-muted">{{ event.seats }}</td>
                                <td>
                                    <span class="{% if event.remainingSeats == 0 %}text-red-400{% elseif event.remainingSeats <= 10 %}text-orange-400{% else %}text-accent{% endif %}">
                                        {{ event.remainingSeats }}
                                    </span>
                                </td>
                                <td>
                                    <div class="flex gap-2">
                                        <a href="{{ path('app_admin_event_reservations', {id: event.id}) }}" class="text-accent p-1" title="View Reservations">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        {% endfor %}
                    {% else %}
                        <tr>
                            <td colspan="6" class="text-center py-8 text-text-muted">
                                No events yet. Create your first event!
                            </td>
                        </tr>
                    {% endif %}
                </tbody>
            </table>
        </div>
    </div>
</main>
{% endblock %}
TWIG;
    }

    private function getAdminReservationsTemplate(): string
    {
        return <<<'TWIG'
{% extends 'base.html.twig' %}

{% block title %}Reservations for {{ event.title }} - Admin - EventHub{% endblock %}

{% block body %}
<main class="flex-1 py-8 px-4">
    <div class="max-w-6xl mx-auto">
        <a href="{{ path('app_admin_events') }}" class="inline-flex items-center gap-2 text-text-muted mb-6">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
            Back to Events
        </a>

        <h1 class="font-display text-4xl text-text mb-2">Reservations</h1>
        <p class="text-text-muted mb-8">for <span class="text-accent">{{ event.title }}</span></p>

        <div class="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
            <table class="w-full">
                <thead class="bg-surface-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Booked At</th>
                    </tr>
                </thead>
                <tbody>
                    {% if reservations|length > 0 %}
                        {% for reservation in reservations %}
                            <tr>
                                <td class="text-text">{{ reservation.name }}</td>
                                <td class="text-text-muted">{{ reservation.email }}</td>
                                <td class="text-text-muted">{{ reservation.phone }}</td>
                                <td class="text-text-muted">
                                    {{ reservation.createdAt|date('M j, Y g:i A') }}
                                </td>
                            </tr>
                        {% endfor %}
                    {% else %}
                        <tr>
                            <td colspan="4" class="text-center py-8 text-text-muted">
                                No reservations for this event.
                            </td>
                        </tr>
                    {% endif %}
                </tbody>
            </table>
        </div>
    </div>
</main>
{% endblock %}
TWIG;
    }
}

import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { getEvents } from '../lib/api';
import { useAuth } from '../contexts/AuthContext';
import { EventCard } from '../components/EventCard';
import { EventCardSkeleton } from '../components/Skeleton';
import type { Event } from '../types';

export function LandingPage() {
  const [events, setEvents] = useState<Event[]>([]);
  const [loading, setLoading] = useState(true);
  const { isAuthenticated } = useAuth();

  useEffect(() => {
    async function fetchEvents() {
      try {
        const data = await getEvents();
        // Sort by date ascending, take first 6
        const sorted = data
          .sort((a, b) => new Date(a.date).getTime() - new Date(b.date).getTime())
          .slice(0, 6);
        setEvents(sorted);
      } catch {
        // Events might not be available yet
        setEvents([]);
      } finally {
        setLoading(false);
      }
    }
    fetchEvents();
  }, []);

  return (
    <main className="flex-1">
      {/* Hero Section */}
      <section className="py-20 px-4 text-center border-b border-border">
        <div className="max-w-3xl mx-auto">
          <h1 className="font-display text-5xl md:text-6xl text-text mb-6">
            Discover & Reserve
            <span className="text-accent block mt-2">Unforgettable Events</span>
          </h1>
          <p className="text-text-muted text-lg mb-8 max-w-xl mx-auto">
            Find the perfect event, reserve your spot instantly with passwordless authentication,
            and create memories that last.
          </p>
          <div className="flex gap-4 justify-center flex-wrap">
            <Link to="/app/events" className="btn-primary">
              Browse Events
            </Link>
            {!isAuthenticated && (
              <Link to="/app/auth" className="btn-secondary">
                Get Started
              </Link>
            )}
          </div>
        </div>
      </section>

      {/* Sign in banner for non-authenticated users */}
      {!isAuthenticated && (
        <section className="bg-accent/10 border-b border-accent/20 py-4 px-4">
          <div className="max-w-7xl mx-auto flex items-center justify-center gap-4 flex-wrap text-center">
            <span className="text-accent">
              Sign in to reserve your spot at upcoming events
            </span>
            <Link to="/app/auth" className="btn-primary text-sm py-2 px-4">
              Sign In Now
            </Link>
          </div>
        </section>
      )}

      {/* Featured Events */}
      <section className="py-16 px-4">
        <div className="max-w-7xl mx-auto">
          <div className="flex items-center justify-between mb-8">
            <h2 className="font-display text-3xl text-text">Upcoming Events</h2>
            <Link
              to="/app/events"
              className="text-accent hover:text-accent-light transition-colors flex items-center gap-1"
            >
              View all
              <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path
                  strokeLinecap="round"
                  strokeLinejoin="round"
                  strokeWidth={2}
                  d="M9 5l7 7-7 7"
                />
              </svg>
            </Link>
          </div>

          {loading ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {Array.from({ length: 6 }).map((_, i) => (
                <EventCardSkeleton key={i} />
              ))}
            </div>
          ) : events.length > 0 ? (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
              {events.map((event) => (
                <EventCard key={event.id} event={event} />
              ))}
            </div>
          ) : (
            <div className="text-center py-12 bg-surface rounded-xl border border-border">
              <p className="text-text-muted">No upcoming events at the moment.</p>
              <p className="text-text-muted text-sm mt-2">Check back soon for new events!</p>
            </div>
          )}
        </div>
      </section>

      {/* Features Section */}
      <section className="py-16 px-4 bg-surface border-t border-border">
        <div className="max-w-7xl mx-auto">
          <h2 className="font-display text-3xl text-text text-center mb-12">
            Why Choose EventHub?
          </h2>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div className="text-center p-6">
              <div className="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg className="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"
                  />
                </svg>
              </div>
              <h3 className="font-display text-xl text-text mb-2">Passwordless Login</h3>
              <p className="text-text-muted">
                Secure authentication with passkeys. No passwords to remember or type.
              </p>
            </div>
            <div className="text-center p-6">
              <div className="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg className="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M13 10V3L4 14h7v7l9-11h-7z"
                  />
                </svg>
              </div>
              <h3 className="font-display text-xl text-text mb-2">Instant Reservations</h3>
              <p className="text-text-muted">
                Reserve your spot in seconds. No complicated checkout process.
              </p>
            </div>
            <div className="text-center p-6">
              <div className="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
                <svg className="w-8 h-8 text-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                  />
                </svg>
              </div>
              <h3 className="font-display text-xl text-text mb-2">Confirmed Instantly</h3>
              <p className="text-text-muted">
                Get immediate confirmation and manage your reservations anytime.
              </p>
            </div>
          </div>
        </div>
      </section>
    </main>
  );
}

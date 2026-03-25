import { useEffect, useState } from 'react';
import { useParams, Link } from 'react-router-dom';
import { getEvent } from '../lib/api';
import { ReservationForm } from '../components/ReservationForm';
import { Skeleton } from '../components/Skeleton';
import type { Event } from '../types';

function formatDate(dateString: string): string {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

export function EventDetailPage() {
  const { id } = useParams<{ id: string }>();
  const [event, setEvent] = useState<Event | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [reserved, setReserved] = useState(false);

  useEffect(() => {
    async function fetchEvent() {
      if (!id) return;

      try {
        const data = await getEvent(id);
        setEvent(data);
      } catch (err) {
        setError(err instanceof Error ? err.message : 'Event not found');
      } finally {
        setLoading(false);
      }
    }
    fetchEvent();
  }, [id]);

  if (loading) {
    return (
      <main className="flex-1 py-8 px-4">
        <div className="max-w-4xl mx-auto">
          <Skeleton className="h-8 w-32 mb-6" />
          <Skeleton className="w-full h-80 rounded-xl mb-8" />
          <Skeleton className="h-10 w-3/4 mb-4" />
          <Skeleton className="h-4 w-1/2 mb-2" />
          <Skeleton className="h-4 w-1/3" />
        </div>
      </main>
    );
  }

  if (error || !event) {
    return (
      <main className="flex-1 py-8 px-4">
        <div className="max-w-4xl mx-auto text-center">
          <h1 className="font-display text-3xl text-text mb-4">Event Not Found</h1>
          <p className="text-text-muted mb-6">{error || 'The event you are looking for does not exist.'}</p>
          <Link to="/app/events" className="btn-primary">
            Browse Events
          </Link>
        </div>
      </main>
    );
  }

  return (
    <main className="flex-1 py-8 px-4">
      <div className="max-w-4xl mx-auto">
        <Link
          to="/app/events"
          className="inline-flex items-center gap-2 text-text-muted hover:text-text mb-6"
        >
          <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
          </svg>
          Back to Events
        </Link>

        {reserved ? (
          <div className="bg-green-900/20 border border-green-600 rounded-xl p-8 text-center">
            <svg
              className="w-16 h-16 text-green-500 mx-auto mb-4"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
              />
            </svg>
            <h2 className="font-display text-2xl text-text mb-2">Reservation Confirmed!</h2>
            <p className="text-text-muted mb-6">
              You have successfully reserved a spot for {event.title}
            </p>
            <div className="flex gap-4 justify-center">
              <Link to="/app/dashboard" className="btn-primary">
                View My Reservations
              </Link>
              <Link to="/app/events" className="btn-secondary">
                Browse More Events
              </Link>
            </div>
          </div>
        ) : (
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div className="lg:col-span-2">
              <img
                src={event.image || '/app/placeholder.svg'}
                alt={event.title}
                className="w-full h-80 object-cover rounded-xl mb-6"
                onError={(e) => {
                  (e.target as HTMLImageElement).src = '/app/placeholder.svg';
                }}
              />

              <h1 className="font-display text-4xl text-text mb-4">{event.title}</h1>

              <div className="flex flex-wrap gap-4 mb-6">
                <div className="flex items-center gap-2 text-text-muted">
                  <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                    />
                  </svg>
                  <span>{formatDate(event.date)}</span>
                </div>

                <div className="flex items-center gap-2 text-text-muted">
                  <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                    />
                    <path
                      strokeLinecap="round"
                      strokeLinejoin="round"
                      strokeWidth={2}
                      d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                  </svg>
                  <span>{event.location}</span>
                </div>
              </div>

              <div className="prose prose-invert max-w-none">
                <p className="text-text-muted whitespace-pre-wrap">{event.description}</p>
              </div>
            </div>

            <div className="lg:col-span-1">
              <div className="bg-surface border border-border rounded-xl p-6 sticky top-24">
                <div className="mb-6">
                  <div className="flex items-center justify-between mb-2">
                    <span className="text-text-muted">Available seats</span>
                    <span
                      className={`font-medium ${
                        event.remainingSeats === 0
                          ? 'text-red-400'
                          : event.remainingSeats <= 10
                          ? 'text-orange-400'
                          : 'text-accent'
                      }`}
                    >
                      {event.remainingSeats} / {event.seats}
                    </span>
                  </div>
                  <div className="w-full bg-surface-light rounded-full h-2">
                    <div
                      className={`h-2 rounded-full transition-all ${
                        event.remainingSeats === 0
                          ? 'bg-red-500'
                          : event.remainingSeats <= 10
                          ? 'bg-orange-500'
                          : 'bg-accent'
                      }`}
                      style={{
                        width: `${((event.seats - event.remainingSeats) / event.seats) * 100}%`,
                      }}
                    ></div>
                  </div>
                </div>

                <ReservationForm
                  eventId={event.id}
                  remainingSeats={event.remainingSeats}
                  onSuccess={() => setReserved(true)}
                />
              </div>
            </div>
          </div>
        )}
      </div>
    </main>
  );
}

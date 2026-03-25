import { useEffect, useState, useMemo } from 'react';
import { getEvents } from '../lib/api';
import { EventCard } from '../components/EventCard';
import { EventCardSkeleton } from '../components/Skeleton';
import type { Event } from '../types';

export function EventsPage() {
  const [events, setEvents] = useState<Event[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');

  useEffect(() => {
    async function fetchEvents() {
      try {
        const data = await getEvents();
        // Sort by date ascending
        const sorted = data.sort(
          (a, b) => new Date(a.date).getTime() - new Date(b.date).getTime()
        );
        setEvents(sorted);
      } catch {
        setEvents([]);
      } finally {
        setLoading(false);
      }
    }
    fetchEvents();
  }, []);

  const filteredEvents = useMemo(() => {
    if (!search.trim()) return events;

    const searchLower = search.toLowerCase();
    return events.filter(
      (event) =>
        event.title.toLowerCase().includes(searchLower) ||
        event.location.toLowerCase().includes(searchLower)
    );
  }, [events, search]);

  return (
    <main className="flex-1 py-8 px-4">
      <div className="max-w-7xl mx-auto">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
          <h1 className="font-display text-4xl text-text">All Events</h1>

          <div className="relative w-full md:w-80">
            <input
              type="search"
              placeholder="Search by title or location..."
              className="input pl-10"
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              aria-label="Search events"
            />
            <svg
              className="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-text-muted"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
              />
            </svg>
          </div>
        </div>

        {loading ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {Array.from({ length: 9 }).map((_, i) => (
              <EventCardSkeleton key={i} />
            ))}
          </div>
        ) : filteredEvents.length > 0 ? (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {filteredEvents.map((event) => (
              <EventCard key={event.id} event={event} />
            ))}
          </div>
        ) : search ? (
          <div className="text-center py-16 bg-surface rounded-xl border border-border">
            <svg
              className="w-16 h-16 text-text-muted mx-auto mb-4"
              fill="none"
              viewBox="0 0 24 24"
              stroke="currentColor"
            >
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
              />
            </svg>
            <p className="text-text-muted">No events found matching "{search}"</p>
            <button
              onClick={() => setSearch('')}
              className="text-accent hover:text-accent-light mt-4"
            >
              Clear search
            </button>
          </div>
        ) : (
          <div className="text-center py-16 bg-surface rounded-xl border border-border">
            <p className="text-text-muted">No events available at the moment.</p>
            <p className="text-text-muted text-sm mt-2">Check back soon for new events!</p>
          </div>
        )}
      </div>
    </main>
  );
}

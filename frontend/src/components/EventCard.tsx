import { Link } from 'react-router-dom';
import type { Event } from '../types';

interface EventCardProps {
  event: Event;
}

function formatDate(dateString: string): string {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function getSeatsStatus(remaining: number): { label: string; className: string } {
  if (remaining === 0) {
    return { label: 'Fully Booked', className: 'bg-red-600 text-white' };
  }
  if (remaining <= 10) {
    return { label: `${remaining} left`, className: 'bg-orange-500 text-white' };
  }
  return { label: `${remaining} seats`, className: 'bg-accent text-background' };
}

export function EventCard({ event }: EventCardProps) {
  const seatsStatus = getSeatsStatus(event.remainingSeats);
  const isSoldOut = event.remainingSeats === 0;

  return (
    <Link
      to={`/app/events/${event.id}`}
      className={`card block ${isSoldOut ? 'opacity-75' : ''}`}
    >
      <div className="relative">
        <img
          src={event.image || '/app/placeholder.svg'}
          alt={event.title}
          className="w-full h-48 object-cover"
          onError={(e) => {
            (e.target as HTMLImageElement).src = '/app/placeholder.svg';
          }}
        />
        <span
          className={`absolute top-3 right-3 px-3 py-1 rounded-full text-sm font-medium ${seatsStatus.className}`}
        >
          {seatsStatus.label}
        </span>
      </div>
      <div className="p-4">
        <h3 className="font-display text-lg text-text mb-2 line-clamp-1">{event.title}</h3>
        <p className="text-text-muted text-sm mb-2">{formatDate(event.date)}</p>
        <p className="text-text-muted text-sm flex items-center gap-1">
          <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
          <span className="line-clamp-1">{event.location}</span>
        </p>
      </div>
    </Link>
  );
}

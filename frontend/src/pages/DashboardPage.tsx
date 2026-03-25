import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { getUserReservations } from '../lib/api';
import { TableRowSkeleton } from '../components/Skeleton';
import type { ReservationWithEventTitle } from '../types';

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

export function DashboardPage() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [reservations, setReservations] = useState<ReservationWithEventTitle[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    async function fetchReservations() {
      try {
        const data = await getUserReservations();
        setReservations(data);
      } catch {
        setReservations([]);
      } finally {
        setLoading(false);
      }
    }
    fetchReservations();
  }, []);

  const handleLogout = () => {
    logout();
    navigate('/app/');
  };

  return (
    <main className="flex-1 py-8 px-4">
      <div className="max-w-5xl mx-auto">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
          <div>
            <h1 className="font-display text-4xl text-text mb-2">My Reservations</h1>
            <p className="text-text-muted">
              Logged in as <span className="text-accent">{user?.email}</span>
            </p>
          </div>
          <button onClick={handleLogout} className="btn-ghost" aria-label="Log out">
            <svg className="w-5 h-5 mr-2 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path
                strokeLinecap="round"
                strokeLinejoin="round"
                strokeWidth={2}
                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
              />
            </svg>
            Logout
          </button>
        </div>

        {loading ? (
          <div className="bg-surface border border-border rounded-xl overflow-hidden">
            <table className="w-full">
              <thead className="bg-surface-light">
                <tr>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Event</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Name</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Phone</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Booked</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {Array.from({ length: 3 }).map((_, i) => (
                  <TableRowSkeleton key={i} cols={4} />
                ))}
              </tbody>
            </table>
          </div>
        ) : reservations.length > 0 ? (
          <div className="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
            <table className="w-full">
              <thead className="bg-surface-light">
                <tr>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Event</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Name</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Phone</th>
                  <th className="px-4 py-3 text-left text-text-muted font-medium">Booked</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border">
                {reservations.map((reservation) => (
                  <tr key={reservation.id} className="hover:bg-surface-light transition-colors">
                    <td className="px-4 py-3">
                      <Link
                        to={`/app/events/${reservation.eventId}`}
                        className="text-accent hover:text-accent-light"
                      >
                        {reservation.eventTitle}
                      </Link>
                    </td>
                    <td className="px-4 py-3 text-text">{reservation.name}</td>
                    <td className="px-4 py-3 text-text-muted">{reservation.phone}</td>
                    <td className="px-4 py-3 text-text-muted">
                      {formatDate(reservation.createdAt)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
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
                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
              />
            </svg>
            <p className="text-text-muted mb-4">You haven't made any reservations yet.</p>
            <Link to="/app/events" className="btn-primary">
              Browse Events
            </Link>
          </div>
        )}
      </div>
    </main>
  );
}

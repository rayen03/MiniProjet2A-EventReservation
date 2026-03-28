import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../contexts/AuthContext';
import { useToast } from './Toast';
import { createReservation } from '../lib/api';
import type { CreateReservationData } from '../types';

interface ReservationFormProps {
  eventId: string;
  remainingSeats: number;
  onSuccess: () => void;
}

export function ReservationForm({ eventId, remainingSeats, onSuccess }: ReservationFormProps) {
  const { isAuthenticated, user } = useAuth();
  const { showToast } = useToast();
  const [loading, setLoading] = useState(false);
  const [formData, setFormData] = useState<Omit<CreateReservationData, 'eventId'>>({
    name: '',
    email: user?.email || '',
    phone: '',
  });

  if (!isAuthenticated) {
    return (
      <div className="bg-surface-light border border-border rounded-lg p-6 text-center">
        <p className="text-text-muted mb-4">Sign in to reserve your spot</p>
        <Link to="/auth" className="btn-primary">
          Sign In
        </Link>
      </div>
    );
  }

  if (remainingSeats === 0) {
    return (
      <div className="bg-surface-light border border-border rounded-lg p-6 text-center">
        <p className="text-red-400">This event is fully booked</p>
      </div>
    );
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);

    try {
      await createReservation({ ...formData, eventId });
      showToast('Reservation confirmed!', 'success');
      onSuccess();
    } catch (error) {
      if (error instanceof Error) {
        if (error.message.includes('already reserved')) {
          showToast('You have already reserved this event', 'error');
        } else if (error.message.includes('full')) {
          showToast('This event is fully booked', 'error');
        } else {
          showToast(error.message, 'error');
        }
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4">
      <div>
        <label htmlFor="name" className="block text-sm text-text-muted mb-1">
          Full Name
        </label>
        <input
          type="text"
          id="name"
          required
          className="input"
          value={formData.name}
          onChange={(e) => setFormData({ ...formData, name: e.target.value })}
        />
      </div>

      <div>
        <label htmlFor="email" className="block text-sm text-text-muted mb-1">
          Email
        </label>
        <input
          type="email"
          id="email"
          required
          className="input"
          value={formData.email}
          onChange={(e) => setFormData({ ...formData, email: e.target.value })}
        />
      </div>

      <div>
        <label htmlFor="phone" className="block text-sm text-text-muted mb-1">
          Phone Number
        </label>
        <input
          type="tel"
          id="phone"
          required
          className="input"
          value={formData.phone}
          onChange={(e) => setFormData({ ...formData, phone: e.target.value })}
        />
      </div>

      <button
        type="submit"
        disabled={loading}
        className="btn-primary w-full"
      >
        {loading ? 'Reserving...' : 'Reserve My Spot'}
      </button>
    </form>
  );
}

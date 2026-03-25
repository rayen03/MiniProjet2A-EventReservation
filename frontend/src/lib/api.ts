import { authFetch } from './auth';
import type {
  Event,
  User,
  Reservation,
  ReservationWithEventTitle,
  AdminReservation,
  CreateEventData,
  UpdateEventData,
  CreateReservationData,
  ApiResponse,
} from '../types';

class ApiError extends Error {
  status: number;

  constructor(message: string, status: number) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
  }
}

async function handleResponse<T>(response: Response): Promise<T> {
  const json = (await response.json()) as ApiResponse<T>;

  if (!response.ok) {
    const message = json.error?.message || 'An error occurred';
    throw new ApiError(message, response.status);
  }

  return json.data as T;
}

// Public API
export async function getEvents(): Promise<Event[]> {
  const response = await fetch('/api/events');
  return handleResponse<Event[]>(response);
}

export async function getEvent(id: string): Promise<Event> {
  const response = await fetch(`/api/events/${id}`);
  return handleResponse<Event>(response);
}

// Authenticated API
export async function getCurrentUser(): Promise<User> {
  const response = await authFetch('/api/auth/me');
  return handleResponse<User>(response);
}

export async function getUserReservations(): Promise<ReservationWithEventTitle[]> {
  const response = await authFetch('/api/reservations');
  return handleResponse<ReservationWithEventTitle[]>(response);
}

export async function createReservation(data: CreateReservationData): Promise<Reservation> {
  const response = await authFetch('/api/reservations', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
  return handleResponse<Reservation>(response);
}

export async function cancelReservation(id: string): Promise<void> {
  const response = await authFetch(`/api/reservations/${id}`, {
    method: 'DELETE',
  });
  if (!response.ok) {
    const json = await response.json();
    throw new ApiError(json.error?.message || 'Failed to cancel reservation', response.status);
  }
}

// Admin API
export async function getAdminEvents(): Promise<Event[]> {
  const response = await authFetch('/api/admin/events');
  return handleResponse<Event[]>(response);
}

export async function createEvent(data: CreateEventData): Promise<Event> {
  const response = await authFetch('/api/admin/events', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
  return handleResponse<Event>(response);
}

export async function updateEvent(id: string, data: UpdateEventData): Promise<Event> {
  const response = await authFetch(`/api/admin/events/${id}`, {
    method: 'PUT',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data),
  });
  return handleResponse<Event>(response);
}

export async function deleteEvent(id: string): Promise<void> {
  const response = await authFetch(`/api/admin/events/${id}`, {
    method: 'DELETE',
  });
  if (!response.ok) {
    const json = await response.json();
    throw new ApiError(json.error?.message || 'Failed to delete event', response.status);
  }
}

export async function getEventReservations(eventId: string): Promise<AdminReservation[]> {
  const response = await authFetch(`/api/admin/events/${eventId}/reservations`);
  return handleResponse<AdminReservation[]>(response);
}

export { ApiError };

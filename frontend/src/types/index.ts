export interface Event {
  id: string;
  title: string;
  description: string;
  date: string;
  location: string;
  seats: number;
  remainingSeats: number;
  image: string;
}

export interface Reservation {
  id: string;
  eventId: string;
  name: string;
  email: string;
  phone: string;
  createdAt: string;
}

export interface ReservationWithEventTitle extends Reservation {
  eventTitle: string;
}

export interface AdminReservation {
  id: string;
  name: string;
  email: string;
  phone: string;
  createdAt: string;
}

export interface User {
  id: string;
  email: string;
  roles: string[];
}

export interface AuthTokens {
  token: string;
  refresh_token: string;
}

export interface ApiResponse<T> {
  data: T | null;
  error: { message: string } | null;
}

export interface CreateEventData {
  title: string;
  description: string;
  date: string;
  location: string;
  seats: number;
  image: string;
}

export interface UpdateEventData {
  title?: string;
  description?: string;
  date?: string;
  location?: string;
  seats?: number;
  image?: string;
}

export interface CreateReservationData {
  eventId: string;
  name: string;
  email: string;
  phone: string;
}

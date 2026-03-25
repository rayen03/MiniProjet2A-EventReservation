import { useEffect, useState } from 'react';
import {
  getAdminEvents,
  createEvent,
  updateEvent,
  deleteEvent,
  getEventReservations,
} from '../lib/api';
import { Modal } from '../components/Modal';
import { useToast } from '../components/Toast';
import { TableRowSkeleton } from '../components/Skeleton';
import type { Event, AdminReservation, CreateEventData, UpdateEventData } from '../types';

type Tab = 'events' | 'reservations';

function formatDate(dateString: string): string {
  const date = new Date(dateString);
  return date.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function toDateTimeLocal(isoString: string): string {
  const date = new Date(isoString);
  const offset = date.getTimezoneOffset();
  const localDate = new Date(date.getTime() - offset * 60 * 1000);
  return localDate.toISOString().slice(0, 16);
}

const emptyEventForm: CreateEventData = {
  title: '',
  description: '',
  date: '',
  location: '',
  seats: 100,
  image: '',
};

export function AdminPage() {
  const { showToast } = useToast();
  const [activeTab, setActiveTab] = useState<Tab>('events');
  const [events, setEvents] = useState<Event[]>([]);
  const [loading, setLoading] = useState(true);

  // Event modal state
  const [modalOpen, setModalOpen] = useState(false);
  const [editingEvent, setEditingEvent] = useState<Event | null>(null);
  const [formData, setFormData] = useState<CreateEventData>(emptyEventForm);
  const [saving, setSaving] = useState(false);

  // Delete confirmation
  const [deleteModalOpen, setDeleteModalOpen] = useState(false);
  const [deletingEvent, setDeletingEvent] = useState<Event | null>(null);
  const [deleting, setDeleting] = useState(false);

  // Reservations state
  const [selectedEventId, setSelectedEventId] = useState<string>('');
  const [reservations, setReservations] = useState<AdminReservation[]>([]);
  const [loadingReservations, setLoadingReservations] = useState(false);

  useEffect(() => {
    fetchEvents();
  }, []);

  async function fetchEvents() {
    try {
      const data = await getAdminEvents();
      setEvents(data);
      if (data.length > 0 && !selectedEventId) {
        setSelectedEventId(data[0].id);
      }
    } catch {
      showToast('Failed to load events', 'error');
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (selectedEventId && activeTab === 'reservations') {
      fetchReservations(selectedEventId);
    }
  }, [selectedEventId, activeTab]);

  async function fetchReservations(eventId: string) {
    setLoadingReservations(true);
    try {
      const data = await getEventReservations(eventId);
      setReservations(data);
    } catch {
      showToast('Failed to load reservations', 'error');
      setReservations([]);
    } finally {
      setLoadingReservations(false);
    }
  }

  const openCreateModal = () => {
    setEditingEvent(null);
    setFormData(emptyEventForm);
    setModalOpen(true);
  };

  const openEditModal = (event: Event) => {
    setEditingEvent(event);
    setFormData({
      title: event.title,
      description: event.description,
      date: toDateTimeLocal(event.date),
      location: event.location,
      seats: event.seats,
      image: event.image,
    });
    setModalOpen(true);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setSaving(true);

    try {
      const payload = {
        ...formData,
        date: new Date(formData.date).toISOString(),
      };

      if (editingEvent) {
        await updateEvent(editingEvent.id, payload as UpdateEventData);
        showToast('Event updated successfully', 'success');
      } else {
        await createEvent(payload);
        showToast('Event created successfully', 'success');
      }

      setModalOpen(false);
      fetchEvents();
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Failed to save event', 'error');
    } finally {
      setSaving(false);
    }
  };

  const openDeleteModal = (event: Event) => {
    setDeletingEvent(event);
    setDeleteModalOpen(true);
  };

  const handleDelete = async () => {
    if (!deletingEvent) return;

    setDeleting(true);
    try {
      await deleteEvent(deletingEvent.id);
      showToast('Event deleted successfully', 'success');
      setDeleteModalOpen(false);
      setDeletingEvent(null);
      fetchEvents();
    } catch (error) {
      showToast(error instanceof Error ? error.message : 'Failed to delete event', 'error');
    } finally {
      setDeleting(false);
    }
  };

  return (
    <main className="flex-1 py-8 px-4">
      <div className="max-w-6xl mx-auto">
        <h1 className="font-display text-4xl text-text mb-8">Admin Dashboard</h1>

        {/* Tabs */}
        <div className="flex gap-4 mb-6 border-b border-border">
          <button
            onClick={() => setActiveTab('events')}
            className={`pb-3 px-2 font-medium transition-colors ${
              activeTab === 'events'
                ? 'text-accent border-b-2 border-accent'
                : 'text-text-muted hover:text-text'
            }`}
          >
            Events
          </button>
          <button
            onClick={() => setActiveTab('reservations')}
            className={`pb-3 px-2 font-medium transition-colors ${
              activeTab === 'reservations'
                ? 'text-accent border-b-2 border-accent'
                : 'text-text-muted hover:text-text'
            }`}
          >
            Reservations
          </button>
        </div>

        {activeTab === 'events' && (
          <>
            <div className="flex justify-end mb-6">
              <button onClick={openCreateModal} className="btn-primary">
                <svg
                  className="w-5 h-5 mr-2 inline"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth={2}
                    d="M12 4v16m8-8H4"
                  />
                </svg>
                Create Event
              </button>
            </div>

            <div className="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
              <table className="w-full">
                <thead className="bg-surface-light">
                  <tr>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Title</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Date</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Location</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Seats</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Remaining</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {loading ? (
                    Array.from({ length: 5 }).map((_, i) => <TableRowSkeleton key={i} cols={6} />)
                  ) : events.length > 0 ? (
                    events.map((event) => (
                      <tr key={event.id} className="hover:bg-surface-light transition-colors">
                        <td className="px-4 py-3 text-text font-medium">{event.title}</td>
                        <td className="px-4 py-3 text-text-muted">{formatDate(event.date)}</td>
                        <td className="px-4 py-3 text-text-muted">{event.location}</td>
                        <td className="px-4 py-3 text-text-muted">{event.seats}</td>
                        <td className="px-4 py-3">
                          <span
                            className={`${
                              event.remainingSeats === 0
                                ? 'text-red-400'
                                : event.remainingSeats <= 10
                                ? 'text-orange-400'
                                : 'text-accent'
                            }`}
                          >
                            {event.remainingSeats}
                          </span>
                        </td>
                        <td className="px-4 py-3">
                          <div className="flex gap-2">
                            <button
                              onClick={() => openEditModal(event)}
                              className="text-accent hover:text-accent-light p-1"
                              aria-label={`Edit ${event.title}`}
                            >
                              <svg
                                className="w-5 h-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                              >
                                <path
                                  strokeLinecap="round"
                                  strokeLinejoin="round"
                                  strokeWidth={2}
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                />
                              </svg>
                            </button>
                            <button
                              onClick={() => openDeleteModal(event)}
                              className="text-red-400 hover:text-red-300 p-1"
                              aria-label={`Delete ${event.title}`}
                            >
                              <svg
                                className="w-5 h-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                              >
                                <path
                                  strokeLinecap="round"
                                  strokeLinejoin="round"
                                  strokeWidth={2}
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                />
                              </svg>
                            </button>
                          </div>
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={6} className="px-4 py-8 text-center text-text-muted">
                        No events yet. Create your first event!
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </>
        )}

        {activeTab === 'reservations' && (
          <>
            <div className="mb-6">
              <label htmlFor="eventSelect" className="block text-text-muted text-sm mb-2">
                Select Event
              </label>
              <select
                id="eventSelect"
                value={selectedEventId}
                onChange={(e) => setSelectedEventId(e.target.value)}
                className="input max-w-md"
              >
                {events.map((event) => (
                  <option key={event.id} value={event.id}>
                    {event.title}
                  </option>
                ))}
              </select>
            </div>

            <div className="bg-surface border border-border rounded-xl overflow-hidden overflow-x-auto">
              <table className="w-full">
                <thead className="bg-surface-light">
                  <tr>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Name</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Email</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Phone</th>
                    <th className="px-4 py-3 text-left text-text-muted font-medium">Booked At</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-border">
                  {loadingReservations ? (
                    Array.from({ length: 3 }).map((_, i) => <TableRowSkeleton key={i} cols={4} />)
                  ) : reservations.length > 0 ? (
                    reservations.map((reservation) => (
                      <tr
                        key={reservation.id}
                        className="hover:bg-surface-light transition-colors"
                      >
                        <td className="px-4 py-3 text-text">{reservation.name}</td>
                        <td className="px-4 py-3 text-text-muted">{reservation.email}</td>
                        <td className="px-4 py-3 text-text-muted">{reservation.phone}</td>
                        <td className="px-4 py-3 text-text-muted">
                          {formatDate(reservation.createdAt)}
                        </td>
                      </tr>
                    ))
                  ) : (
                    <tr>
                      <td colSpan={4} className="px-4 py-8 text-center text-text-muted">
                        No reservations for this event.
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
          </>
        )}

        {/* Create/Edit Event Modal */}
        <Modal
          isOpen={modalOpen}
          onClose={() => setModalOpen(false)}
          title={editingEvent ? 'Edit Event' : 'Create Event'}
        >
          <form onSubmit={handleSubmit} className="space-y-4">
            <div>
              <label htmlFor="title" className="block text-text-muted text-sm mb-1">
                Title
              </label>
              <input
                type="text"
                id="title"
                required
                className="input"
                value={formData.title}
                onChange={(e) => setFormData({ ...formData, title: e.target.value })}
              />
            </div>

            <div>
              <label htmlFor="description" className="block text-text-muted text-sm mb-1">
                Description
              </label>
              <textarea
                id="description"
                required
                rows={3}
                className="input"
                value={formData.description}
                onChange={(e) => setFormData({ ...formData, description: e.target.value })}
              />
            </div>

            <div>
              <label htmlFor="date" className="block text-text-muted text-sm mb-1">
                Date & Time
              </label>
              <input
                type="datetime-local"
                id="date"
                required
                className="input"
                value={formData.date}
                onChange={(e) => setFormData({ ...formData, date: e.target.value })}
              />
            </div>

            <div>
              <label htmlFor="location" className="block text-text-muted text-sm mb-1">
                Location
              </label>
              <input
                type="text"
                id="location"
                required
                className="input"
                value={formData.location}
                onChange={(e) => setFormData({ ...formData, location: e.target.value })}
              />
            </div>

            <div>
              <label htmlFor="seats" className="block text-text-muted text-sm mb-1">
                Total Seats
              </label>
              <input
                type="number"
                id="seats"
                required
                min={1}
                className="input"
                value={formData.seats}
                onChange={(e) => setFormData({ ...formData, seats: parseInt(e.target.value) })}
              />
            </div>

            <div>
              <label htmlFor="image" className="block text-text-muted text-sm mb-1">
                Image URL
              </label>
              <input
                type="url"
                id="image"
                required
                className="input"
                placeholder="https://example.com/image.jpg"
                value={formData.image}
                onChange={(e) => setFormData({ ...formData, image: e.target.value })}
              />
            </div>

            <div className="flex gap-3 pt-4">
              <button type="submit" disabled={saving} className="btn-primary flex-1">
                {saving ? 'Saving...' : editingEvent ? 'Update Event' : 'Create Event'}
              </button>
              <button
                type="button"
                onClick={() => setModalOpen(false)}
                className="btn-ghost flex-1"
              >
                Cancel
              </button>
            </div>
          </form>
        </Modal>

        {/* Delete Confirmation Modal */}
        <Modal
          isOpen={deleteModalOpen}
          onClose={() => setDeleteModalOpen(false)}
          title="Delete Event"
        >
          <p className="text-text-muted mb-6">
            Are you sure you want to delete "{deletingEvent?.title}"? This action cannot be undone.
          </p>
          <div className="flex gap-3">
            <button
              onClick={handleDelete}
              disabled={deleting}
              className="btn bg-red-600 text-white hover:bg-red-700 flex-1"
            >
              {deleting ? 'Deleting...' : 'Delete'}
            </button>
            <button
              onClick={() => setDeleteModalOpen(false)}
              className="btn-ghost flex-1"
            >
              Cancel
            </button>
          </div>
        </Modal>
      </div>
    </main>
  );
}

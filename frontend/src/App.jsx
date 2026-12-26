import { useEffect, useState } from 'react';
import { X } from 'lucide-react';
import Home from './pages/Home';
import Login from './pages/Login';
import Dashboard from './pages/Dashboard';
import Rooms from './pages/Rooms';
import Reservations from './pages/Reservations';
import Customers from './pages/Customers';
import ClientPortal from './pages/ClientPortal';
import Services from './pages/Services';
import ContactUs from './pages/ContactUS';
import Sidebar from './components/Sidebar';
import Header from './components/Header';
import { INITIAL_ROOMS, INITIAL_RESERVATIONS, INITIAL_CUSTOMERS, INITIAL_SERVICES } from './data';
import { createMyClient, createMyReservation, createReservation, createRoom, createService, deleteService, fetchClients, fetchMyReservations, fetchReservations, fetchRooms, fetchServices, saveReservationStatus, saveRoomPrice, saveRoomStatus, updateService } from './services/hotelApi';
import api from './services/api';

const dateAfter = (days) => {
  const date = new Date();
  date.setDate(date.getDate() + days);
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
};

const loadRooms = () => {
  try {
    const saved = JSON.parse(localStorage.getItem('maison-rooms') || 'null');
    if (Array.isArray(saved)) return saved;
  } catch { /* Use the starter inventory when local storage is unavailable. */ }
  return INITIAL_ROOMS;
};

export default function App({ initialViewMode = 'home' }) {
  const [viewMode, setViewMode] = useState(initialViewMode);
  const [contactReturnMode, setContactReturnMode] = useState('home');
  const [activeTab, setActiveTab] = useState('dashboard');
  const [mobileOpen, setMobileOpen] = useState(false);
  const [sidebarHidden, setSidebarHidden] = useState(() => {
    try { return localStorage.getItem('ouyy-sidebar-hidden') === 'true'; } catch { return false; }
  });

  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [currentUser, setCurrentUser] = useState(null);

  const [rooms, setRooms] = useState(loadRooms);
  const [reservations, setReservations] = useState(INITIAL_RESERVATIONS);
  const [customers, setCustomers] = useState(INITIAL_CUSTOMERS);
  const [services, setServices] = useState(INITIAL_SERVICES);
  const [apiError, setApiError] = useState('');

  const [bookingModalOpen, setBookingModalOpen] = useState(false);
  const [bookingError, setBookingError] = useState('');
  const [bookingSubmitting, setBookingSubmitting] = useState(false);
  const [bookingForm, setBookingForm] = useState({
    guestName: '',
    email: '',
    roomNumber: '101',
    checkIn: dateAfter(1),
    checkOut: dateAfter(4),
    guests: 2,
    status: 'Confirmed',
    notes: '',
    selectedServices: {}
  });

  const [profileModalOpen, setProfileModalOpen] = useState(false);
  const [profileSubmitting, setProfileSubmitting] = useState(false);
  const [profileError, setProfileError] = useState('');
  const [profileForm, setProfileForm] = useState({
    first_name: '',
    last_name: '',
    phone: '',
    address: '',
    identity_type: 'CIN',
    identity_number: ''
  });

  const openProfileModal = () => {
    const nameParts = (currentUser?.name || '').trim().split(/\s+/);
    setProfileForm((prev) => ({
      ...prev,
      first_name: prev.first_name || nameParts[0] || '',
      last_name: prev.last_name || nameParts.slice(1).join(' ') || ''
    }));
    setProfileError('');
    setProfileModalOpen(true);
  };

  const openBookingWithRoom = (roomNumber = '101') => {
    setBookingError('');
    const nextRoomNumber = roomNumber || rooms.find((room) => room.status === 'Available')?.number || '101';
    const nextRoom = rooms.find((room) => String(room.number) === String(nextRoomNumber));
    setBookingForm((prev) => ({
      ...prev,
      guestName: viewMode === 'client' ? currentUser?.name || '' : prev.guestName,
      email: viewMode === 'client' ? currentUser?.email || '' : prev.email,
      roomNumber: nextRoomNumber,
      guests: Math.min(prev.guests, nextRoom?.capacity || 1),
      selectedServices: {}
    }));
    setBookingModalOpen(true);
  };

  const handleLoginSuccess = (userObj) => {
    setCurrentUser(userObj);
    setIsAuthenticated(true);
    setViewMode(userObj.space === 'client' ? 'client' : 'staff');
    setActiveTab('dashboard');
    setApiError('');
    if (userObj.space !== 'client') {
      Promise.all([fetchRooms(), fetchReservations(), fetchClients(), fetchServices()]).then(([nextRooms, nextReservations, nextClients, nextServices]) => {
        const clientsById = new Map(nextClients.map((client) => [String(client.id), client]));
        setRooms(nextRooms); setReservations(nextReservations.map((reservation) => ({ ...reservation, email: reservation.email || clientsById.get(String(reservation.clientId))?.email || '' }))); setCustomers(nextClients); setServices(nextServices);
      }).catch((error) => {
        setApiError(error.message || 'Could not load hotel data from Laravel.');
        setRooms([]); setReservations([]); setCustomers([]); setServices([]);
      });
    } else {
      setCustomers([]);
      fetchServices().then(setServices).catch(() => {});
      fetchRooms()
        .then(setRooms)
        .catch((error) => { setApiError(error.message || 'Could not load rooms from Laravel.'); setRooms([]); });
      if (userObj.hasClientProfile) {
        fetchMyReservations()
          .then(setReservations)
          .catch((error) => { setApiError(error.message || 'Could not load your reservations.'); setReservations([]); });
      } else {
        // The client profile does not exist yet; it will be created from the booking dialog.
        setReservations([]);
      }
    }
  };

  useEffect(() => {
    api.get('/api/user').then((response) => {
      const user = response.data;
      handleLoginSuccess({ name: user.name, email: user.email, space: user.role, role: user.role, hasClientProfile: !!user.client });
    }).catch(() => api.setToken(null));
    fetchServices().then(setServices).catch(() => {});
  }, []);

  const saveService = async (id, payload) => {
    try {
      if (id) await updateService(id, payload);
      else await createService(payload);
      setServices(await fetchServices());
      return null;
    } catch (error) {
      const serverErrors = error.response?.data?.errors || {};
      const firstError = Object.values(serverErrors)[0]?.[0];
      return firstError || error.message || 'Could not save the service.';
    }
  };

  const removeService = async (id) => {
    try {
      await deleteService(id);
      setServices(await fetchServices());
      return null;
    } catch (error) {
      return error.message || 'Could not delete the service.';
    }
  };

  const handleLogout = () => {
    api.post('/api/logout').catch(() => {});
    api.setToken(null);
    setIsAuthenticated(false);
    setCurrentUser(null);
    setViewMode('home');
  };

  const toggleSidebar = () => setSidebarHidden((hidden) => {
    const next = !hidden;
    try { localStorage.setItem('ouyy-sidebar-hidden', String(next)); } catch { /* Keep the preference for this session. */ }
    return next;
  });

  const updateRoomStatus = async (roomId, newStatus) => {
    const room = rooms.find((item) => item.id === roomId);
    if (!room) return false;
    try {
      await saveRoomStatus(room, newStatus);
      setRooms((prev) => prev.map((item) => item.id === roomId ? { ...item, status: newStatus, guest: newStatus === 'Available' ? null : item.guest } : item));
      return true;
    } catch (error) { setApiError(error.message); return false; }
  };

  const updateRoomPrice = async (roomId, price) => {
    const nextPrice = Number(price);
    if (!Number.isFinite(nextPrice) || nextPrice <= 0) return false;
    const selected = rooms.find((room) => room.id === roomId);
    if (!selected) return false;
    try { await saveRoomPrice(selected, nextPrice); setRooms((prev) => prev.map((room) => room.roomTypeId === selected.roomTypeId ? { ...room, price: nextPrice } : room)); return true; }
    catch (error) { setApiError(error.message); return false; }
  };

  const addRoom = async (details) => {
    const number = String(details.number).trim();
    if (!number || rooms.some((room) => String(room.number) === number)) return false;
    const newRoom = {
      ...details,
      id: `room-${Date.now()}`,
      number,
      floor: Number(details.floor),
      price: Number(details.price),
      capacity: Number(details.capacity),
      status: 'Available',
      size: details.size || 'New residence',
      bedType: details.bedType || 'King Bed',
      description: details.description || 'A new OUYY residence.',
      amenities: [],
      image: INITIAL_ROOMS[0].image,
      guest: null
    };
    if (![newRoom.floor, newRoom.price, newRoom.capacity].every(Number.isFinite) || newRoom.price <= 0 || newRoom.capacity <= 0) return false;
    try { const saved = await createRoom(newRoom, rooms); setRooms((prev) => [...prev, saved]); return true; }
    catch (error) { setApiError(error.message); return false; }
  };

  const updateReservationStatus = async (resId, newStatus) => {
    const targetRes = reservations.find((reservation) => reservation.id === resId);
    if (!targetRes) return;
    try {
      await saveReservationStatus(targetRes, newStatus);
      setReservations((prev) => prev.map((reservation) => reservation.id === resId ? { ...reservation, status: newStatus } : reservation));
      if (newStatus === 'Checked In') setRooms((prev) => prev.map((room) => room.id === targetRes.roomId ? { ...room, status: 'Occupied', guest: targetRes.guestName } : room));
      if (newStatus === 'Cancelled') setRooms((prev) => prev.map((room) => room.id === targetRes.roomId ? { ...room, status: 'Available', guest: null } : room));
    } catch (error) { setApiError(error.message); }
  };

  const handleCreateBooking = async (event) => {
    event.preventDefault();
    await submitBooking();
  };

  const submitBooking = async () => {
    setBookingError('');
    if (viewMode === 'client' && !currentUser?.hasClientProfile) {
      // First reservation: ask the guest to create his profile first.
      openProfileModal();
      return;
    }
    if (viewMode !== 'client' && (!bookingForm.guestName.trim() || !bookingForm.email.trim())) {
      setBookingError('Enter the guest name and email before confirming the reservation.');
      return;
    }

    const selectedRoom =
      rooms.find((room) => room.number === bookingForm.roomNumber) || rooms[0];

    let newReservation;
    setBookingSubmitting(true);
    try {
      newReservation = viewMode === 'client'
        ? await createMyReservation(bookingForm, rooms)
        : await createReservation(bookingForm, rooms, customers);
    } catch (error) {
      if (viewMode === 'client' && error.response?.status === 422 && String(error.message).includes('not linked')) {
        setBookingSubmitting(false);
        openProfileModal();
        return;
      }
      setBookingError(error.message || 'Could not create reservation.');
      setBookingSubmitting(false);
      return;
    }

    setReservations((prev) => [newReservation, ...prev]);

    if (bookingForm.status === 'Checked In') await updateRoomStatus(selectedRoom.id, 'Occupied');

    setBookingModalOpen(false);
    setBookingError('');
    setBookingSubmitting(false);
    setBookingForm({
      guestName: '',
      email: '',
      roomNumber: '101',
      checkIn: dateAfter(1),
      checkOut: dateAfter(4),
      guests: 2,
      status: 'Confirmed',
      notes: '',
      selectedServices: {}
    });

    if (viewMode === 'staff') {
      setActiveTab('reservations');
    }
  };

  const bookingRoom = rooms.find((room) => String(room.number) === String(bookingForm.roomNumber));
  const bookingRoomServices = bookingRoom?.services || [];
  const includedBookingServices = bookingRoomServices.filter((service) => service.type === 'included' && service.isActive !== false);
  const selectableBookingServices = [
    ...bookingRoomServices.filter((service) => service.type !== 'included' && service.isActive !== false),
    ...services
      .filter((service) => service.isActive !== false && (!service.roomTypes || service.roomTypes.length === 0))
      .map((service) => ({ id: service.id, name: service.name, description: service.description, category: service.category, type: 'optional', price: 0, hotelWide: true }))
  ];

  const toggleBookingService = (serviceId, checked) => {
    setBookingForm((prev) => {
      const nextSelected = { ...(prev.selectedServices || {}) };
      if (checked) nextSelected[serviceId] = 1;
      else delete nextSelected[serviceId];
      return { ...prev, selectedServices: nextSelected };
    });
  };

  const updateBookingServiceQuantity = (serviceId, quantity) => {
    setBookingForm((prev) => ({
      ...prev,
      selectedServices: {
        ...(prev.selectedServices || {}),
        [serviceId]: Math.max(1, Math.min(99, Number(quantity) || 1))
      }
    }));
  };

  const handleProfileSubmit = async (event) => {
    event.preventDefault();
    setProfileError('');
    setProfileSubmitting(true);
    try {
      await createMyClient(profileForm);
      setCurrentUser((prev) => ({ ...prev, hasClientProfile: true }));
      setProfileModalOpen(false);
      setProfileSubmitting(false);
      // Continue with the reservation the guest was making.
      await submitBooking();
    } catch (error) {
      const serverErrors = error.response?.data?.errors || {};
      const firstError = Object.values(serverErrors)[0]?.[0];
      setProfileError(firstError || error.message || 'Could not create the client profile.');
      setProfileSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-[#f3f6f8] text-[#18364a] antialiased selection:bg-[#18364a] selection:text-[#f3f6f8]">
      {viewMode === 'home' && (
        <Home
          rooms={rooms}
          services={services}
          isAuthenticated={isAuthenticated}
          currentUser={currentUser}
          onNavigateLogin={() => setViewMode('login')}
          onNavigateAdmin={() => setViewMode(currentUser?.space === 'client' ? 'client' : 'staff')}
          onNavigateContact={() => { setContactReturnMode('home'); setViewMode('contact'); }}
        />
      )}

      {viewMode === 'contact' && (
        <ContactUs onBackHome={() => setViewMode(contactReturnMode)} />
      )}

      {viewMode === 'login' && (
        <Login
          onLoginSuccess={handleLoginSuccess}
          onBackHome={() => setViewMode('home')}
        />
      )}

      {viewMode === 'client' && (
        <ClientPortal user={currentUser} reservations={reservations} rooms={rooms} onBook={(roomNumber) => openBookingWithRoom(roomNumber)} onLogout={handleLogout} onContactReception={() => { setContactReturnMode('client'); setViewMode('contact'); }} />
      )}

      {viewMode === 'staff' && (
        <div className={`admin-layout staff-shell ${sidebarHidden ? 'sidebar-hidden' : ''}`} data-space={currentUser?.space}>
          <Sidebar
            activeTab={activeTab}
            setActiveTab={setActiveTab}
            mobileOpen={mobileOpen}
            role={currentUser?.space}
            currentUser={currentUser}
            setMobileOpen={setMobileOpen}
            onOpenBooking={() => openBookingWithRoom()}
          />
          <div className="staff-main">
          <Header
            setMobileOpen={setMobileOpen}
            sidebarHidden={sidebarHidden}
            onToggleSidebar={toggleSidebar}
            onOpenBooking={() => openBookingWithRoom()}
            currentUser={currentUser}
            onBackHome={() => setViewMode('home')}
            onLogout={handleLogout}
          />
            <main className="admin-content">
              {apiError && <div role="alert" className="mb-4 rounded border border-[#d7a7a7] bg-[#fff5f5] px-4 py-3 text-sm text-[#7d3030]">{apiError}</div>}
              {activeTab === 'dashboard' && (
                <Dashboard
                  rooms={rooms}
                  reservations={reservations}
                  setActiveTab={setActiveTab}
                  onSelectRoomForBooking={openBookingWithRoom}
                  currentUser={currentUser}
                  role={currentUser?.space}
                />
              )}

              {activeTab === 'rooms' && (
                <Rooms
                  rooms={rooms}
                  updateRoomStatus={updateRoomStatus}
                  updateRoomPrice={updateRoomPrice}
                  onAddRoom={addRoom}
                  canManageRooms={currentUser?.space === 'admin'}
                  onSelectRoomForBooking={openBookingWithRoom}
                />
              )}

              {activeTab === 'services' && (
                <Services
                  services={services}
                  canManage={currentUser?.space === 'admin'}
                  onSaveService={saveService}
                  onDeleteService={removeService}
                />
              )}

              {activeTab === 'reservations' && (
                <Reservations
                  reservations={reservations}
                  updateReservationStatus={updateReservationStatus}
                  onOpenBooking={() => openBookingWithRoom()}
                />
              )}

              {activeTab === 'customers' && (
                <Customers customers={customers} />
              )}
            </main>
          </div>
        </div>
      )}

      {bookingModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#18364a]/45 p-4 backdrop-blur-xs">
          <div className="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-xl border border-[#d6dbdf] bg-[#ffffff] p-6 shadow-2xl sm:p-8">
            <div className="flex items-start justify-between border-b border-[#d6dbdf] pb-4">
              <div>
                <p className="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#547b96]">
                  OUYY · RESERVATIONS
                </p>
                <h3 className="font-serif-display mt-1 text-3xl font-medium text-[#18364a]">
                  Book your stay
                </h3>
              </div>
              <button
                onClick={() => setBookingModalOpen(false)}
                className="rounded-full p-1.5 text-[#69757a] hover:bg-[#e0e7ec] hover:text-[#18364a]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>

            <form onSubmit={handleCreateBooking} className="mt-5 space-y-4">
              {viewMode !== 'client' && <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Guest Full Name
                  </label>
                  <input
                    type="text"
                    required
                    placeholder="e.g., Claire Beaumont"
                    value={bookingForm.guestName}
                    onChange={(event) =>
                      setBookingForm({
                        ...bookingForm,
                        guestName: event.target.value
                      })
                    }
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>

                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Email Address
                  </label>
                  <input
                    type="email"
                    required
                    placeholder="claire@domain.com"
                    value={bookingForm.email}
                    onChange={(event) =>
                      setBookingForm({
                        ...bookingForm,
                        email: event.target.value
                      })
                    }
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>
              </div>}

              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Select Residence
                  </label>
                  <select
                    value={bookingForm.roomNumber}
                    onChange={(event) => {
                      const nextRoom = rooms.find((room) => String(room.number) === event.target.value);
                      setBookingForm({
                        ...bookingForm,
                        roomNumber: event.target.value,
                        guests: Math.min(bookingForm.guests, nextRoom?.capacity || 1),
                        selectedServices: {}
                      });
                    }}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  >
                    {rooms.map((room) => (
                      <option key={room.id} value={room.number}>
                        #{room.number} {room.name} (€{room.price}/nt)
                      </option>
                    ))}
                  </select>
                </div>

                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">Number of guests</label>
                  <select
                    value={bookingForm.guests}
                    onChange={(event) => setBookingForm({ ...bookingForm, guests: Number(event.target.value) })}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  >
                    {Array.from({ length: Math.max(1, rooms.find((room) => String(room.number) === String(bookingForm.roomNumber))?.capacity || 1) }, (_, index) => index + 1).map((count) => (
                      <option key={count} value={count}>{count} {count === 1 ? 'guest' : 'guests'}</option>
                    ))}
                  </select>
                </div>
              </div>

              {viewMode !== 'client' && <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Arrival Status
                  </label>
                  <select
                    value={bookingForm.status}
                    onChange={(event) =>
                      setBookingForm({
                        ...bookingForm,
                        status: event.target.value
                      })
                    }
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  >
                    <option value="Confirmed">Confirmed</option>
                    <option value="Checked In">Checked In (Immediate)</option>
                    <option value="Pending">Pending</option>
                  </select>
              </div>}

              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Check-In Date
                  </label>
                  <input
                    type="date"
                    required
                    value={bookingForm.checkIn}
                    onChange={(event) =>
                      setBookingForm({
                        ...bookingForm,
                        checkIn: event.target.value
                      })
                    }
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>

                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Check-Out Date
                  </label>
                  <input
                    type="date"
                    required
                    value={bookingForm.checkOut}
                    onChange={(event) =>
                      setBookingForm({
                        ...bookingForm,
                        checkOut: event.target.value
                      })
                    }
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>
              </div>

              {(includedBookingServices.length > 0 || selectableBookingServices.length > 0) && (
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Services &amp; games
                  </label>

                  <div className="max-h-60 space-y-2 overflow-y-auto rounded-md border border-[#cad1d7] bg-[#f3f6f8] p-2">
                    {includedBookingServices.map((service) => (
                      <div key={service.id} className="flex items-start gap-2.5 rounded-md border border-[#18364a]/25 bg-[#e0e7ec]/70 px-2.5 py-2">
                        <input
                          type="checkbox"
                          checked
                          disabled
                          readOnly
                          aria-label={`${service.name} included`}
                          className="mt-0.5 h-4 w-4 rounded border-[#cad1d7] accent-[#18364a]"
                        />
                        <div className="min-w-0 flex-1">
                          <p className="text-xs font-medium text-[#18364a]">
                            {service.name}
                            <span className="ml-1.5 rounded-full bg-[#18364a] px-2 py-0.5 text-[10px] font-semibold text-[#f3f6f8]">Included</span>
                          </p>
                          {service.description && <p className="mt-0.5 text-[11px] leading-snug text-[#69757a]">{service.description}</p>}
                        </div>
                        <span className="shrink-0 text-[10px] uppercase tracking-[.08em] text-[#69757a]">Always included</span>
                      </div>
                    ))}

                    {selectableBookingServices.map((service) => {
                      const selectedQuantity = bookingForm.selectedServices?.[service.id];
                      const isSelected = selectedQuantity != null;
                      const priceLabel = service.price > 0 ? `€${service.price}` : service.hotelWide ? 'Free' : 'Optional';
                      return (
                        <div key={service.id} className={`flex items-start gap-2.5 rounded-md border px-2.5 py-2 transition-colors ${isSelected ? 'border-[#18364a] bg-[#e0e7ec]/70' : 'border-transparent bg-white'}`}>
                          <input
                            type="checkbox"
                            checked={isSelected}
                            onChange={(event) => toggleBookingService(service.id, event.target.checked)}
                            className="mt-0.5 h-4 w-4 rounded border-[#cad1d7] accent-[#18364a]"
                          />
                          <div className="min-w-0 flex-1">
                            <p className="text-xs font-medium text-[#18364a]">
                              {service.name}
                              <span className="font-normal text-[#69757a]"> · {priceLabel}</span>
                              {service.category === 'game' && <span className="ml-1.5 rounded-full bg-[#547b96]/12 px-2 py-0.5 text-[10px] text-[#547b96]">Game</span>}
                            </p>
                            {service.description && <p className="mt-0.5 text-[11px] leading-snug text-[#69757a]">{service.description}</p>}
                          </div>
                          {isSelected && (
                            <input
                              type="number"
                              min="1"
                              max="99"
                              value={selectedQuantity}
                              onChange={(event) => updateBookingServiceQuantity(service.id, event.target.value)}
                              aria-label={`Quantity for ${service.name}`}
                              className="h-7 w-16 rounded border border-[#cad1d7] bg-white px-2 text-xs text-[#18364a] focus:border-[#18364a] focus:outline-none"
                            />
                          )}
                        </div>
                      );
                    })}
                  </div>
                  <p className="mt-1.5 text-[11px] text-[#69757a]">Included services are always selected and cannot be removed. Optional services can be added to the reservation.</p>
                </div>
              )}

              <div>
                <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                  Concierge Preferences (Optional)
                </label>
                <input
                  type="text"
                  placeholder="e.g., Feather-free pillows, late arrival, garden view..."
                  value={bookingForm.notes}
                  onChange={(event) =>
                    setBookingForm({
                      ...bookingForm,
                      notes: event.target.value
                    })
                  }
                  className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                />
              </div>

              <div className="mt-6 flex items-center justify-end gap-3 border-t border-[#d6dbdf] pt-4">
                <button
                  type="button"
                  onClick={() => setBookingModalOpen(false)}
                  className="rounded-[6px] border border-[#cad1d7] px-4 py-2.5 text-xs font-medium text-[#46545a] hover:text-[#18364a]"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={bookingSubmitting}
                  className="rounded-[6px] bg-[#18364a] px-6 py-2.5 text-xs font-medium text-[#f3f6f8] hover:bg-[#547b96]"
                >
                  {bookingSubmitting ? 'Creating reservation…' : 'Confirm Reservation'}
                </button>
              </div>
              {bookingError && <p role="alert" className="mt-3 rounded border border-[#d7a7a7] bg-[#fff5f5] px-3 py-2 text-xs text-[#7d3030]">{bookingError}</p>}
            </form>
          </div>
        </div>
      )}

      {profileModalOpen && (
        <div className="fixed inset-0 z-[60] flex items-center justify-center bg-[#18364a]/55 p-4 backdrop-blur-xs">
          <div className="w-full max-w-lg rounded-xl border border-[#d6dbdf] bg-[#ffffff] p-6 shadow-2xl sm:p-8">
            <div className="flex items-start justify-between border-b border-[#d6dbdf] pb-4">
              <div>
                <p className="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#547b96]">
                  CLIENT PROFILE
                </p>
                <h3 className="font-serif-display mt-1 text-3xl font-medium text-[#18364a]">
                  Add me as a client
                </h3>
                <p className="mt-1 text-sm text-[#69757a]">
                  Before your first reservation, tell reception who you are.
                </p>
              </div>
              <button
                onClick={() => setProfileModalOpen(false)}
                className="rounded-full p-1.5 text-[#69757a] hover:bg-[#e0e7ec] hover:text-[#18364a]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>

            <form onSubmit={handleProfileSubmit} className="mt-5 space-y-4">
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    First name
                  </label>
                  <input
                    type="text"
                    required
                    maxLength={100}
                    value={profileForm.first_name}
                    onChange={(event) => setProfileForm({ ...profileForm, first_name: event.target.value })}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Last name
                  </label>
                  <input
                    type="text"
                    required
                    maxLength={100}
                    value={profileForm.last_name}
                    onChange={(event) => setProfileForm({ ...profileForm, last_name: event.target.value })}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                  Phone
                </label>
                <input
                  type="tel"
                  required
                  maxLength={30}
                  placeholder="e.g., 06 12 34 56 78"
                  value={profileForm.phone}
                  onChange={(event) => setProfileForm({ ...profileForm, phone: event.target.value })}
                  className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                />
              </div>

              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Identity type
                  </label>
                  <select
                    value={profileForm.identity_type}
                    onChange={(event) => setProfileForm({ ...profileForm, identity_type: event.target.value })}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  >
                    <option value="CIN">CIN</option>
                    <option value="Passport">Passport</option>
                    <option value="Resident_Card">Resident Card</option>
                  </select>
                </div>
                <div>
                  <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                    Identity number
                  </label>
                  <input
                    type="text"
                    required
                    maxLength={50}
                    placeholder="e.g., BK123456"
                    value={profileForm.identity_number}
                    onChange={(event) => setProfileForm({ ...profileForm, identity_number: event.target.value })}
                    className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                  />
                </div>
              </div>

              <div>
                <label className="mb-1.5 block text-xs font-medium text-[#18364a]">
                  Address (optional)
                </label>
                <input
                  type="text"
                  maxLength={255}
                  placeholder="City, street..."
                  value={profileForm.address}
                  onChange={(event) => setProfileForm({ ...profileForm, address: event.target.value })}
                  className="w-full rounded-md border border-[#cad1d7] bg-[#f3f6f8] px-3.5 py-2 text-sm text-[#18364a] focus:border-[#18364a] focus:outline-none"
                />
              </div>

              <div className="mt-6 flex items-center justify-end gap-3 border-t border-[#d6dbdf] pt-4">
                <button
                  type="button"
                  onClick={() => setProfileModalOpen(false)}
                  className="rounded-[6px] border border-[#cad1d7] bg-[#f3f6f8] px-4 py-2.5 text-xs font-medium text-[#46545a] hover:text-[#18364a]"
                >
                  Cancel
                </button>
                <button
                  type="submit"
                  disabled={profileSubmitting}
                  className="rounded-[6px] bg-[#18364a] px-6 py-2.5 text-xs font-medium text-[#f3f6f8] hover:bg-[#547b96]"
                >
                  {profileSubmitting ? 'Saving profile...' : 'Save and continue'}
                </button>
              </div>
              {profileError && <p role="alert" className="mt-3 rounded border border-[#d7a7a7] bg-[#fff5f5] px-3 py-2 text-xs text-[#7d3030]">{profileError}</p>}
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

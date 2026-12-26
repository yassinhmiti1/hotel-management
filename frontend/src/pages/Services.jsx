import { useEffect, useState } from 'react';
import { Check, Gamepad2, Pencil, Plus, Sparkles, Tag, Trash2, X } from 'lucide-react';
import { fetchRoomTypes } from '../services/hotelApi';

const formatPrice = (price) => (price == null ? null : `€${Number(price).toFixed(2).replace(/\.00$/, '')}`);

const emptyLinks = (roomTypes = []) => Object.fromEntries(roomTypes.map((roomType) => [
  roomType.id,
  { enabled: false, type: 'optional', price: '' }
]));

export default function Services({
  services = [],
  canManage = false,
  onSaveService,
  onDeleteService
}) {
  const [categoryFilter, setCategoryFilter] = useState('all');
  const [roomTypes, setRoomTypes] = useState([]);
  const [modalOpen, setModalOpen] = useState(false);
  const [editingService, setEditingService] = useState(null);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');
  const [pageError, setPageError] = useState('');
  const [form, setForm] = useState({
    name: '',
    description: '',
    category: 'service',
    is_active: true,
    links: {}
  });

  useEffect(() => {
    fetchRoomTypes().then(setRoomTypes).catch(() => setRoomTypes([]));
  }, []);

  const activeCount = services.filter((service) => service.isActive).length;
  const serviceCount = services.filter((service) => service.category !== 'game').length;
  const gameCount = services.filter((service) => service.category === 'game').length;
  const filteredServices = services.filter((service) => {
    if (categoryFilter === 'all') return true;
    if (categoryFilter === 'game') return service.category === 'game';
    return service.category !== 'game';
  });

  const openAdd = () => {
    setEditingService(null);
    setForm({
      name: '',
      description: '',
      category: 'service',
      is_active: true,
      links: emptyLinks(roomTypes)
    });
    setFormError('');
    setModalOpen(true);
  };

  const openEdit = (service) => {
    const links = emptyLinks(roomTypes);
    (service.roomTypes || []).forEach((linked) => {
      links[linked.id] = {
        enabled: true,
        type: linked.type || 'optional',
        price: linked.price != null ? String(linked.price) : ''
      };
    });
    setEditingService(service);
    setForm({
      name: service.name,
      description: service.description || '',
      category: service.category || 'service',
      is_active: service.isActive,
      links
    });
    setFormError('');
    setModalOpen(true);
  };

  const updateLink = (roomTypeId, patch) => {
    setForm((prev) => ({
      ...prev,
      links: {
        ...prev.links,
        [roomTypeId]: { ...(prev.links[roomTypeId] || { enabled: false, type: 'optional', price: '' }), ...patch }
      }
    }));
  };

  const handleSubmit = async (event) => {
    event.preventDefault();
    setSaving(true);
    setFormError('');
    setPageError('');

    const roomTypesPayload = roomTypes
      .filter((roomType) => form.links[roomType.id]?.enabled)
      .map((roomType) => {
        const link = form.links[roomType.id];
        return {
          id: roomType.id,
          type: link.type,
          price: link.type === 'included' || link.price === '' ? null : Number(link.price)
        };
      });

    const error = await onSaveService(editingService?.id || null, {
      name: form.name.trim(),
      description: form.description.trim(),
      category: form.category,
      is_active: !!form.is_active,
      room_types: roomTypesPayload
    });

    if (error) {
      setFormError(error);
      setSaving(false);
      return;
    }

    setModalOpen(false);
    setSaving(false);
  };

  const handleDelete = async (service) => {
    if (!window.confirm(`Delete "${service.name}"?`)) return;
    setPageError('');
    const error = await onDeleteService(service.id);
    if (error) setPageError(error);
  };

  return (
    <div className="space-y-10">
      <div className="flex flex-wrap items-end justify-between gap-5">
        <div className="max-w-2xl">
          <p className="text-xs font-semibold uppercase tracking-[0.2em] text-[#547b96]">HOTEL SERVICES</p>
          <h1 className="font-serif-display mt-3 text-5xl font-normal leading-[1.08] tracking-tight text-[#18364a] sm:text-6xl">Services &amp; games</h1>
          <p className="mt-5 text-base leading-relaxed text-[#46545a]">
            {canManage
              ? 'Manage the services and games offered to guests, and link them to room types.'
              : 'View the services and games offered to guests. Only an administrator can edit them.'}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-3">
          <div className="rounded-lg border border-[#d6dbdf] bg-[#ffffff] px-4 py-3 text-xs text-[#69757a]">
            <span className="font-semibold text-[#18364a]">{activeCount}</span> active · <span className="font-semibold text-[#18364a]">{services.length}</span> total
          </div>
          {canManage && (
            <button onClick={openAdd} className="inline-flex min-h-11 items-center gap-2 rounded-[5px] bg-[#18364a] px-4 text-sm font-semibold text-white transition hover:bg-[#547b96]">
              <Plus size={16} /> Add service / game
            </button>
          )}
        </div>
      </div>

      {pageError && <p role="alert" className="rounded border border-[#d7a7a7] bg-[#fff5f5] px-4 py-3 text-sm text-[#7d3030]">{pageError}</p>}

      <div className="flex flex-wrap items-center justify-between gap-4 border-y border-[#d6dbdf] py-4">
        <div className="flex flex-wrap items-center gap-2">
          {[
            { id: 'all', label: `All (${services.length})` },
            { id: 'service', label: `Services (${serviceCount})` },
            { id: 'game', label: `Games & activities (${gameCount})` }
          ].map((tab) => (
            <button
              key={tab.id}
              onClick={() => setCategoryFilter(tab.id)}
              className={`rounded-full px-4 py-2 text-xs font-medium tracking-wide transition-all ${
                categoryFilter === tab.id
                  ? 'bg-[#18364a] text-[#f3f6f8]'
                  : 'border border-[#d6dbdf] bg-[#ffffff] text-[#46545a] hover:border-[#18364a] hover:text-[#18364a]'
              }`}
            >
              {tab.label}
            </button>
          ))}
        </div>
        <span className="text-xs text-[#69757a]">Showing {filteredServices.length} of {services.length}</span>
      </div>

      {filteredServices.length === 0 ? (
        <div className="rounded-xl border border-[#d6dbdf] bg-[#ffffff] px-6 py-16 text-center">
          {categoryFilter === 'game' ? <Gamepad2 className="mx-auto h-6 w-6 text-[#547b96]" /> : <Sparkles className="mx-auto h-6 w-6 text-[#547b96]" />}
          <h2 className="mt-3 font-serif-display text-2xl text-[#18364a]">Nothing here yet</h2>
          <p className="mt-1 text-sm text-[#69757a]">
            {canManage ? 'Use “Add service / game” to create the first one.' : 'No items match this filter.'}
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
          {filteredServices.map((service) => {
            const isGame = service.category === 'game';
            const Icon = isGame ? Gamepad2 : Sparkles;
            return (
              <article key={service.id} className="flex flex-col rounded-lg border border-[#d6dbdf] bg-[#ffffff] p-6 transition-all duration-300 hover:border-[#9cb2c3]">
                <div className="flex items-start justify-between gap-4">
                  <div className="flex items-center gap-3">
                    <span className="grid h-10 w-10 place-items-center rounded-full bg-[#e0e7ec] text-[#18364a]">
                      <Icon size={17} />
                    </span>
                    <div>
                      <p className="text-[11px] font-semibold uppercase tracking-[0.16em] text-[#547b96]">
                        {isGame ? 'Game · Activity' : 'Service'} #{service.id}
                      </p>
                      <h2 className="font-serif-display text-2xl font-medium text-[#18364a]">{service.name}</h2>
                    </div>
                  </div>
                  <span className={`shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${service.isActive ? 'bg-[#18364a] text-[#f3f6f8]' : 'bg-stone-200 text-stone-600'}`}>
                    {service.isActive ? 'Active' : 'Inactive'}
                  </span>
                </div>

                <p className="mt-4 flex-1 text-sm leading-relaxed text-[#46545a]">{service.description}</p>

                <div className="mt-5 border-t border-[#d6dbdf] pt-4">
                  <p className="mb-2.5 text-xs font-semibold uppercase tracking-[0.14em] text-[#69757a]">Available on room types</p>
                  {service.roomTypes?.length ? (
                    <div className="flex flex-wrap gap-2">
                      {service.roomTypes.map((roomType) => (
                        <span
                          key={roomType.id}
                          className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs ${
                            roomType.type === 'included'
                              ? 'border-[#18364a] bg-[#e0e7ec] text-[#18364a]'
                              : 'border-[#cad1d7] bg-[#ffffff] text-[#46545a]'
                          }`}
                        >
                          {roomType.type === 'included' ? <Check size={12} /> : <Tag size={12} />}
                          {roomType.name}
                          <span className="text-[#69757a]">
                            {roomType.type === 'included' ? '· Included' : `· ${formatPrice(roomType.price) || 'Optional'}`}
                          </span>
                        </span>
                      ))}
                    </div>
                  ) : (
                    <p className="text-xs text-[#69757a]">Hotel-wide · not linked to a room type.</p>
                  )}
                </div>

                {canManage && (
                  <div className="mt-5 flex items-center justify-end gap-2 border-t border-[#d6dbdf] pt-4">
                    <button onClick={() => openEdit(service)} className="inline-flex items-center gap-1.5 rounded border border-[#cad1d7] px-3 py-1.5 text-xs font-medium text-[#46545a] hover:border-[#18364a] hover:text-[#18364a]">
                      <Pencil size={13} /> Edit
                    </button>
                    <button onClick={() => handleDelete(service)} className="inline-flex items-center gap-1.5 rounded border border-[#d7a7a7] px-3 py-1.5 text-xs font-medium text-[#7d3030] hover:bg-[#fff5f5]">
                      <Trash2 size={13} /> Delete
                    </button>
                  </div>
                )}
              </article>
            );
          })}
        </div>
      )}

      {modalOpen && (
        <div className="fixed inset-0 z-[60] grid place-items-center bg-[#18364a]/45 p-4 backdrop-blur-sm">
          <form onSubmit={handleSubmit} className="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-lg border border-[#d6dbdf] bg-white p-5 shadow-2xl sm:p-6">
            <div className="flex items-start justify-between gap-4 border-b border-[#e0e7ec] pb-4">
              <div>
                <p className="text-[10px] font-bold uppercase tracking-[0.14em] text-[#547b96]">SERVICES &amp; GAMES</p>
                <h2 className="mt-1 text-xl font-semibold text-[#18364a]">{editingService ? 'Edit item' : 'Add service or game'}</h2>
                <p className="mt-1 text-xs text-[#69757a]">Services appear on the home page and on linked room types.</p>
              </div>
              <button type="button" onClick={() => setModalOpen(false)} aria-label="Close" className="rounded p-1 text-[#69757a] hover:bg-[#edf1f3]">
                <X size={17} />
              </button>
            </div>

            <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
              <label className="text-xs font-semibold text-[#46545a]">
                Name
                <input
                  required
                  maxLength={255}
                  type="text"
                  value={form.name}
                  onChange={(event) => setForm({ ...form, name: event.target.value })}
                  placeholder="e.g. Hammam or Billiard"
                  className="mt-1.5 block h-10 w-full rounded border border-[#cad1d7] px-3 text-sm font-normal text-[#18364a] outline-none focus:border-[#547b96]"
                />
              </label>
              <label className="text-xs font-semibold text-[#46545a]">
                Type
                <select
                  value={form.category}
                  onChange={(event) => setForm({ ...form, category: event.target.value })}
                  className="mt-1.5 block h-10 w-full rounded border border-[#cad1d7] bg-white px-3 text-sm font-normal text-[#18364a] outline-none focus:border-[#547b96]"
                >
                  <option value="service">Service</option>
                  <option value="game">Game / activity</option>
                </select>
              </label>
              <label className="text-xs font-semibold text-[#46545a] sm:col-span-2">
                Description
                <textarea
                  rows="2"
                  maxLength={2000}
                  value={form.description}
                  onChange={(event) => setForm({ ...form, description: event.target.value })}
                  placeholder="Short description shown to guests..."
                  className="mt-1.5 block w-full rounded border border-[#cad1d7] px-3 py-2 text-sm font-normal text-[#18364a] outline-none focus:border-[#547b96]"
                />
              </label>
              <label className="flex items-center gap-2 text-xs font-semibold text-[#46545a] sm:col-span-2">
                <input
                  type="checkbox"
                  checked={form.is_active}
                  onChange={(event) => setForm({ ...form, is_active: event.target.checked })}
                  className="h-4 w-4 rounded border-[#cad1d7]"
                />
                Active (visible for guests)
              </label>
            </div>

            <div className="mt-5 border-t border-[#e0e7ec] pt-4">
              <p className="text-xs font-semibold uppercase tracking-[0.14em] text-[#69757a]">Room type links (optional)</p>
              {roomTypes.length === 0 ? (
                <p className="mt-2 text-xs text-[#69757a]">No room types found.</p>
              ) : (
                <div className="mt-3 space-y-2">
                  {roomTypes.map((roomType) => {
                    const link = form.links[roomType.id] || { enabled: false, type: 'optional', price: '' };
                    return (
                      <div key={roomType.id} className="flex flex-wrap items-center gap-3 rounded border border-[#e0e7ec] px-3 py-2">
                        <label className="flex min-w-24 items-center gap-2 text-xs font-semibold text-[#18364a]">
                          <input
                            type="checkbox"
                            checked={!!link.enabled}
                            onChange={(event) => updateLink(roomType.id, { enabled: event.target.checked })}
                            className="h-4 w-4 rounded border-[#cad1d7]"
                          />
                          {roomType.name}
                        </label>
                        <select
                          disabled={!link.enabled}
                          value={link.type}
                          onChange={(event) => updateLink(roomType.id, { type: event.target.value })}
                          className="h-9 rounded border border-[#cad1d7] bg-white px-2 text-xs text-[#18364a] outline-none disabled:opacity-50"
                        >
                          <option value="included">Included</option>
                          <option value="optional">Optional</option>
                        </select>
                        <input
                          disabled={!link.enabled || link.type === 'included'}
                          type="number"
                          min="0"
                          step="0.01"
                          value={link.price}
                          onChange={(event) => updateLink(roomType.id, { price: event.target.value })}
                          placeholder="Price €"
                          className="h-9 w-28 rounded border border-[#cad1d7] px-2 text-xs text-[#18364a] outline-none disabled:opacity-50"
                        />
                      </div>
                    );
                  })}
                </div>
              )}
            </div>

            {formError && <p role="alert" className="mt-3 rounded border border-[#d7a7a7] bg-[#fff5f5] px-3 py-2 text-xs text-[#7d3030]">{formError}</p>}

            <div className="mt-5 flex justify-end gap-2 border-t border-[#e0e7ec] pt-4">
              <button type="button" onClick={() => setModalOpen(false)} className="rounded border border-[#cad1d7] px-3 py-2 text-xs text-[#46545a]">Cancel</button>
              <button type="submit" disabled={saving} className="rounded bg-[#18364a] px-4 py-2 text-xs font-semibold text-white hover:bg-[#547b96] disabled:opacity-60">
                {saving ? 'Saving...' : editingService ? 'Save changes' : 'Create'}
              </button>
            </div>
          </form>
        </div>
      )}
    </div>
  );
}

import React, { useMemo, useState } from "react";
import { Head } from "@inertiajs/react";
import { Ban, Eye, Radio, Trash2 } from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { AdminSlideOver } from "@/components/admin/AdminSlideOver";
import { useDirection } from "@/components/shell/DirectionContext";
import {
  formatCurrency,
  routeArrow,
  translatePlaceName,
  translateRideStatus,
} from "@/lib/i18n";

interface AdminRideItem {
  id: string;
  originName: string;
  originLat: number;
  originLng: number;
  destName: string;
  destLat: number;
  destLng: number;
  departureTime: string;
  totalSeats: number;
  availableSeats: number;
  price: number;
  status: string;
  liveLocationSharingEnabled: boolean;
  driverLat: number | null;
  driverLng: number | null;
  driver?: { id: string; name: string; email?: string };
  bookings?: Array<{
    id: string;
    status: string;
    seatsRequested: number;
    passenger?: { name: string };
  }>;
}

interface RidesProps {
  rides: AdminRideItem[];
  filters: { search: string; status: string };
}

export default function AdminRides({ rides: initialRides, filters }: RidesProps) {
  const { lang } = useDirection();
  const [rides, setRides] = useState<AdminRideItem[]>(initialRides);
  const [search, setSearch] = useState(filters.search || "");
  const [statusFilter, setStatusFilter] = useState(filters.status || "ALL");
  const [selectedRide, setSelectedRide] = useState<AdminRideItem | null>(null);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return rides.filter((r) => {
      if (statusFilter !== "ALL" && r.status !== statusFilter) return false;
      if (!q) return true;
      return (
        r.originName.toLowerCase().includes(q) ||
        r.destName.toLowerCase().includes(q) ||
        (r.driver?.name || "").toLowerCase().includes(q)
      );
    });
  }, [rides, search, statusFilter]);

  async function handleForceCancel(rideId: string) {
    const res = await fetch(`/admin/rides/${rideId}/cancel`, { method: "POST" });
    if (res.ok) {
      const data = await res.json();
      setRides((prev) =>
        prev.map((r) => (r.id === rideId ? { ...r, ...data.ride, status: "CANCELLED", availableSeats: 0 } : r))
      );
    }
  }

  async function handleDelete(rideId: string) {
    const res = await fetch(`/admin/rides/${rideId}`, { method: "DELETE" });
    if (res.ok) {
      setRides((prev) => prev.filter((r) => r.id !== rideId));
      if (selectedRide?.id === rideId) setSelectedRide(null);
    }
  }

  const statuses = [
    { key: "ALL", label: lang === "ar" ? "الكل" : "All" },
    { key: "OPEN", label: lang === "ar" ? "نشطة / مجدولة" : "Active / Open" },
    { key: "COMPLETED", label: lang === "ar" ? "مكتملة" : "Completed" },
    { key: "CANCELLED", label: lang === "ar" ? "ملغاة" : "Cancelled" },
  ];

  return (
    <AdminLayout
      title={lang === "ar" ? "الرحلات والعمليات الحية" : "Rides & Live Operations"}
      subtitle={
        lang === "ar"
          ? "مراقبة الرحلات، التتبع المباشر، والإلغاء الإجباري المتسلسل"
          : "Monitor live rides, GPS sharing, and force-cancel with full cascade"
      }
      searchValue={search}
      onSearchChange={setSearch}
    >
      <Head title="Along Admin — Rides" />

      <div className="mb-4 flex flex-wrap gap-2">
        {statuses.map((st) => (
          <button
            key={st.key}
            type="button"
            onClick={() => setStatusFilter(st.key)}
            className={`rounded-xl px-3.5 py-2 text-xs font-bold transition ${
              statusFilter === st.key
                ? "bg-[#1E90FF] text-white"
                : "border border-[#DCE3EE] bg-white text-[#5E6878]"
            }`}
          >
            {st.label}
          </button>
        ))}
      </div>

      {/* Desktop Table */}
      <div className="hidden overflow-hidden rounded-2xl border border-[#DCE3EE] bg-white shadow-xs lg:block">
        <table className="w-full text-start text-xs">
          <thead className="border-b border-[#DCE3EE] bg-[#F4F7FB] text-[#5E6878]">
            <tr>
              <th className="p-3.5 text-start">{lang === "ar" ? "المسار" : "Route"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "السائق" : "Driver"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "السعر والمقاعد" : "Fare & Seats"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "الحالة و GPS" : "Status & GPS"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "الإجراءات" : "Actions"}</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[#E9EEF5]">
            {filtered.map((r) => (
              <tr key={r.id} className="hover:bg-[#F9FBFD]">
                <td className="p-3.5">
                  <p className="font-bold text-[#050412]">
                    {translatePlaceName(r.originName, lang)} {routeArrow(lang)}{" "}
                    {translatePlaceName(r.destName, lang)}
                  </p>
                  <p className="text-[11px] text-[#5E6878]">
                    {new Date(r.departureTime).toLocaleString()}
                  </p>
                </td>
                <td className="p-3.5 font-semibold text-[#050412]">{r.driver?.name}</td>
                <td className="p-3.5">
                  <p className="font-extrabold text-[#1E90FF]">
                    {formatCurrency(Math.round(r.price), lang)}
                  </p>
                  <p className="text-[11px] text-[#5E6878]">
                    {r.availableSeats} / {r.totalSeats} {lang === "ar" ? "متاح" : "avail"}
                  </p>
                </td>
                <td className="p-3.5">
                  <div className="flex flex-wrap items-center gap-1.5">
                    <span
                      className={`rounded-full px-2.5 py-0.5 font-bold ${
                        r.status === "OPEN"
                          ? "bg-[#DCFCE7] text-[#16A34A]"
                          : r.status === "CANCELLED"
                            ? "bg-[#FEE2E2] text-[#DC2626]"
                            : "bg-[#E9EEF5] text-[#5E6878]"
                      }`}
                    >
                      {translateRideStatus(r.status, lang)}
                    </span>
                    {r.liveLocationSharingEnabled && r.status === "OPEN" && (
                      <span className="inline-flex items-center gap-1 rounded-full bg-[#EBF5FF] px-2 py-0.5 text-[10px] font-bold text-[#1E90FF]">
                        <Radio className="h-3 w-3" /> GPS
                      </span>
                    )}
                  </div>
                </td>
                <td className="p-3.5">
                  <div className="flex flex-wrap gap-1.5">
                    <button
                      type="button"
                      onClick={() => setSelectedRide(r)}
                      className="inline-flex items-center gap-1 rounded-lg border border-[#DCE3EE] bg-white px-2.5 py-1 font-bold text-[#050412]"
                    >
                      <Eye className="h-3.5 w-3.5" />
                      {lang === "ar" ? "تفاصيل" : "Details"}
                    </button>
                    {r.status === "OPEN" && (
                      <button
                        type="button"
                        onClick={() => handleForceCancel(r.id)}
                        className="inline-flex items-center gap-1 rounded-lg bg-[#FEF3C7] px-2.5 py-1 font-bold text-[#D97706]"
                      >
                        <Ban className="h-3.5 w-3.5" />
                        {lang === "ar" ? "إلغاء إجباري" : "Force Cancel"}
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={() => handleDelete(r.id)}
                      className="inline-flex items-center gap-1 rounded-lg bg-[#FEE2E2] px-2.5 py-1 font-bold text-[#DC2626]"
                    >
                      <Trash2 className="h-3.5 w-3.5" />
                      {lang === "ar" ? "حذف" : "Delete"}
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {/* Mobile Cards */}
      <div className="space-y-3 lg:hidden">
        {filtered.map((r) => (
          <div key={r.id} className="rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs">
            <p className="text-sm font-extrabold text-[#050412]">
              {translatePlaceName(r.originName, lang)} {routeArrow(lang)}{" "}
              {translatePlaceName(r.destName, lang)}
            </p>
            <p className="mt-1 text-xs text-[#5E6878]">
              {r.driver?.name} • {formatCurrency(Math.round(r.price), lang)} • {r.availableSeats}/
              {r.totalSeats}
            </p>
            <div className="mt-3 flex flex-wrap gap-1.5 text-xs">
              <button
                type="button"
                onClick={() => setSelectedRide(r)}
                className="rounded-lg border border-[#DCE3EE] px-2.5 py-1.5 font-bold"
              >
                {lang === "ar" ? "تفاصيل" : "Details"}
              </button>
              {r.status === "OPEN" && (
                <button
                  type="button"
                  onClick={() => handleForceCancel(r.id)}
                  className="rounded-lg bg-[#FEF3C7] px-2.5 py-1.5 font-bold text-[#D97706]"
                >
                  {lang === "ar" ? "إلغاء إجباري" : "Force Cancel"}
                </button>
              )}
              <button
                type="button"
                onClick={() => handleDelete(r.id)}
                className="rounded-lg bg-[#FEE2E2] px-2.5 py-1.5 font-bold text-[#DC2626]"
              >
                {lang === "ar" ? "حذف" : "Delete"}
              </button>
            </div>
          </div>
        ))}
      </div>

      <AdminSlideOver
        open={Boolean(selectedRide)}
        title={
          selectedRide
            ? `${selectedRide.originName} → ${selectedRide.destName}`
            : ""
        }
        subtitle={selectedRide?.driver?.name}
        onClose={() => setSelectedRide(null)}
      >
        {selectedRide && (
          <div className="space-y-4 text-xs">
            <div className="rounded-xl bg-[#F4F7FB] p-3.5 space-y-1">
              <p>
                <strong>Origin:</strong> {selectedRide.originLat}, {selectedRide.originLng}
              </p>
              <p>
                <strong>Dest:</strong> {selectedRide.destLat}, {selectedRide.destLng}
              </p>
              <p>
                <strong>Live GPS:</strong>{" "}
                {selectedRide.driverLat != null
                  ? `${selectedRide.driverLat}, ${selectedRide.driverLng}`
                  : "Not sharing"}
              </p>
            </div>

            <div>
              <h3 className="mb-2 font-extrabold text-[#050412]">
                {lang === "ar" ? "الركاب والحجوزات" : "Bookings"} ({selectedRide.bookings?.length ?? 0})
              </h3>
              {(selectedRide.bookings ?? []).length === 0 ? (
                <p className="text-[#8E98A8]">{lang === "ar" ? "لا توجد حجوزات." : "No bookings yet."}</p>
              ) : (
                <div className="space-y-1.5">
                  {(selectedRide.bookings ?? []).map((b) => (
                    <div key={b.id} className="flex justify-between rounded-xl border border-[#DCE3EE] p-2.5">
                      <span className="font-bold text-[#050412]">
                        {b.passenger?.name ?? "Passenger"} ({b.seatsRequested})
                      </span>
                      <span className="font-bold text-[#1E90FF]">{b.status}</span>
                    </div>
                  ))}
                </div>
              )}
            </div>
          </div>
        )}
      </AdminSlideOver>
    </AdminLayout>
  );
}

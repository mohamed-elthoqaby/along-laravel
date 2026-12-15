import React, { useState } from "react";
import { Head } from "@inertiajs/react";
import { Ban } from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { useDirection } from "@/components/shell/DirectionContext";
import {
  formatCurrency,
  routeArrow,
  translateBookingStatus,
  translatePickupStage,
  translatePlaceName,
  translateStandbyStatus,
} from "@/lib/i18n";

interface AdminBookingItem {
  id: string;
  seatsRequested: number;
  status: string;
  pickupStage: string;
  offeredPrice: number | null;
  counterOfferPrice: number | null;
  agreedPrice: number | null;
  passenger?: { id: string; name: string; phone?: string };
  ride?: {
    id: string;
    originName: string;
    destName: string;
    price: number;
    driver?: { name: string };
  };
}

interface AdminStandbyItem {
  id: string;
  seatsRequested: number;
  status: string;
  passenger?: { name: string; phone?: string } | null;
  ride?: { originName: string; destName: string; driverName?: string } | null;
}

interface BookingsProps {
  bookings: AdminBookingItem[];
  standby: AdminStandbyItem[];
}

export default function AdminBookings({
  bookings: initialBookings,
  standby: initialStandby,
}: BookingsProps) {
  const { lang } = useDirection();
  const [tab, setTab] = useState<"bookings" | "standby">("bookings");
  const [bookings, setBookings] = useState<AdminBookingItem[]>(initialBookings);
  const [standby, setStandby] = useState<AdminStandbyItem[]>(initialStandby);

  async function handleForceCancelBooking(bookingId: string) {
    const res = await fetch(`/admin/bookings/${bookingId}/cancel`, { method: "POST" });
    if (res.ok) {
      const data = await res.json();
      setBookings((prev) =>
        prev.map((b) => (b.id === bookingId ? { ...b, status: data.booking.status } : b))
      );
      if (data.promotedStandby) {
        setStandby((prev) =>
          prev.map((s) =>
            String(s.id) === String(data.promotedStandby.id)
              ? { ...s, status: "OFFERED" }
              : s
          )
        );
      }
    }
  }

  return (
    <AdminLayout
      title={lang === "ar" ? "الحجوزات وقائمة الانتظار" : "Bookings & Standby Queue"}
      subtitle={
        lang === "ar"
          ? "مسار تفاوض الأسعار، مراحل الالتقاء، واستعادة المقاعد تلقائياً"
          : "Full fare negotiation trail, pickup stages, and atomic seat restoration"
      }
    >
      <Head title="Along Admin — Bookings & Standby" />

      <div className="mb-4 flex gap-2">
        <button
          type="button"
          onClick={() => setTab("bookings")}
          className={`rounded-xl px-4 py-2 text-xs font-bold ${
            tab === "bookings"
              ? "bg-[#1E90FF] text-white"
              : "border border-[#DCE3EE] bg-white text-[#5E6878]"
          }`}
        >
          {lang === "ar" ? `الحجوزات (${bookings.length})` : `Bookings (${bookings.length})`}
        </button>
        <button
          type="button"
          onClick={() => setTab("standby")}
          className={`rounded-xl px-4 py-2 text-xs font-bold ${
            tab === "standby"
              ? "bg-[#1E90FF] text-white"
              : "border border-[#DCE3EE] bg-white text-[#5E6878]"
          }`}
        >
          {lang === "ar"
            ? `قائمة الانتظار (${standby.length})`
            : `Standby Queue (${standby.length})`}
        </button>
      </div>

      {tab === "bookings" ? (
        <>
          <div className="hidden overflow-hidden rounded-2xl border border-[#DCE3EE] bg-white shadow-xs lg:block">
            <table className="w-full text-start text-xs">
              <thead className="border-b border-[#DCE3EE] bg-[#F4F7FB] text-[#5E6878]">
                <tr>
                  <th className="p-3.5 text-start">{lang === "ar" ? "الراكب والمسار" : "Passenger & Route"}</th>
                  <th className="p-3.5 text-start">{lang === "ar" ? "تفاوض السعر" : "Fare Trail"}</th>
                  <th className="p-3.5 text-start">{lang === "ar" ? "مرحلة الالتقاء" : "Pickup Stage"}</th>
                  <th className="p-3.5 text-start">{lang === "ar" ? "الحالة" : "Status"}</th>
                  <th className="p-3.5 text-start">{lang === "ar" ? "إجراء" : "Action"}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-[#E9EEF5]">
                {bookings.map((b) => (
                  <tr key={b.id} className="hover:bg-[#F9FBFD]">
                    <td className="p-3.5">
                      <p className="font-bold text-[#050412]">{b.passenger?.name}</p>
                      {b.ride && (
                        <p className="text-[11px] text-[#5E6878]">
                          {translatePlaceName(b.ride.originName, lang)} {routeArrow(lang)}{" "}
                          {translatePlaceName(b.ride.destName, lang)}
                        </p>
                      )}
                    </td>
                    <td className="p-3.5 text-[11px]">
                      <span className="text-[#5E6878]">
                        Base: {formatCurrency(Math.round(b.ride?.price ?? 0), lang)}
                      </span>
                      {b.offeredPrice != null && (
                        <span className="ms-2 font-semibold text-[#050412]">
                          Off: {formatCurrency(Math.round(b.offeredPrice), lang)}
                        </span>
                      )}
                      {b.counterOfferPrice != null && (
                        <span className="ms-2 font-semibold text-[#D97706]">
                          Ctr: {formatCurrency(Math.round(b.counterOfferPrice), lang)}
                        </span>
                      )}
                      {b.agreedPrice != null && (
                        <span className="ms-2 font-extrabold text-[#16A34A]">
                          Agreed: {formatCurrency(Math.round(b.agreedPrice), lang)}
                        </span>
                      )}
                    </td>
                    <td className="p-3.5 font-semibold text-[#5E6878]">
                      {translatePickupStage(b.pickupStage, lang)}
                    </td>
                    <td className="p-3.5">
                      <span
                        className={`rounded-full px-2.5 py-0.5 font-bold ${
                          b.status === "CONFIRMED"
                            ? "bg-[#DCFCE7] text-[#16A34A]"
                            : ["PENDING", "COUNTER_OFFERED"].includes(b.status)
                              ? "bg-[#FEF3C7] text-[#D97706]"
                              : "bg-[#FEE2E2] text-[#DC2626]"
                        }`}
                      >
                        {translateBookingStatus(b.status, lang)}
                      </span>
                    </td>
                    <td className="p-3.5">
                      {["PENDING", "COUNTER_OFFERED", "CONFIRMED"].includes(b.status) && (
                        <button
                          type="button"
                          onClick={() => handleForceCancelBooking(b.id)}
                          className="inline-flex items-center gap-1 rounded-lg bg-[#FEE2E2] px-2.5 py-1 font-bold text-[#DC2626]"
                        >
                          <Ban className="h-3.5 w-3.5" />
                          {lang === "ar" ? "إلغاء واستعادة المقعد" : "Force Cancel"}
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Mobile Cards */}
          <div className="space-y-3 lg:hidden">
            {bookings.length === 0 ? (
              <p className="rounded-2xl border border-[#DCE3EE] bg-white p-6 text-center text-xs text-[#5E6878]">
                {lang === "ar" ? "لا توجد حجوزات." : "No bookings yet."}
              </p>
            ) : (
              bookings.map((b) => (
                <div key={b.id} className="rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs">
                  <div className="flex items-center justify-between gap-2">
                    <p className="text-sm font-extrabold text-[#050412]">{b.passenger?.name}</p>
                    <span className="rounded-full bg-[#EBF5FF] px-2.5 py-0.5 text-[11px] font-bold text-[#1E90FF]">
                      {translateBookingStatus(b.status, lang)}
                    </span>
                  </div>
                  {b.ride && (
                    <p className="mt-1 text-xs text-[#5E6878]">
                      {translatePlaceName(b.ride.originName, lang)} {routeArrow(lang)}{" "}
                      {translatePlaceName(b.ride.destName, lang)}
                    </p>
                  )}
                  {["PENDING", "COUNTER_OFFERED", "CONFIRMED"].includes(b.status) && (
                    <button
                      type="button"
                      onClick={() => handleForceCancelBooking(b.id)}
                      className="mt-3 rounded-lg bg-[#FEE2E2] px-3 py-1.5 text-xs font-bold text-[#DC2626]"
                    >
                      {lang === "ar" ? "إلغاء واستعادة المقعد" : "Force Cancel & Restore"}
                    </button>
                  )}
                </div>
              ))
            )}
          </div>
        </>
      ) : (
        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs">
          {standby.length === 0 ? (
            <p className="py-6 text-center text-xs text-[#5E6878]">
              {lang === "ar" ? "لا توجد طلبات في قائمة الانتظار." : "No standby requests."}
            </p>
          ) : (
            <div className="space-y-2.5">
              {standby.map((s) => (
                <div
                  key={s.id}
                  className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#E9EEF5] p-3 text-xs"
                >
                  <div>
                    <p className="font-bold text-[#050412]">{s.passenger?.name}</p>
                    {s.ride && (
                      <p className="text-[11px] text-[#5E6878]">
                        {s.ride.originName} → {s.ride.destName}
                      </p>
                    )}
                  </div>
                  <span className="rounded-full bg-[#FEF3C7] px-2.5 py-0.5 font-bold text-[#D97706]">
                    {translateStandbyStatus(s.status, lang)} ({s.seatsRequested})
                  </span>
                </div>
              ))}
            </div>
          )}
        </div>
      )}
    </AdminLayout>
  );
}

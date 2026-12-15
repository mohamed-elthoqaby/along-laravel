import React, { useMemo, useState } from "react";
import { Head } from "@inertiajs/react";
import { MessageSquare, Star, Trash2 } from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { AdminSlideOver } from "@/components/admin/AdminSlideOver";
import { useDirection } from "@/components/shell/DirectionContext";

interface AdminReviewItem {
  id: string;
  rating: number;
  comment: string | null;
  createdAt: string | null;
  reviewer?: { name: string } | null;
  reviewee?: { name: string; averageRating: number | null } | null;
  ride?: { originName: string; destName: string } | null;
}

interface AdminChatSummary {
  id: string;
  messagesCount: number;
  driverName: string | null;
  passengerName: string | null;
  route: string;
}

interface ReviewsProps {
  reviews: AdminReviewItem[];
  chatRooms: AdminChatSummary[];
  filters: { lowOnly: boolean };
}

export default function AdminReviews({
  reviews: initialReviews,
  chatRooms,
  filters,
}: ReviewsProps) {
  const { lang } = useDirection();
  const [reviews, setReviews] = useState<AdminReviewItem[]>(initialReviews);
  const [lowOnly, setLowOnly] = useState(Boolean(filters.lowOnly));
  const [transcript, setTranscript] = useState<{
    room: { route: string; driverName: string; passengerName: string };
    messages: Array<{ id: string; content: string; sender?: { name: string } | null; createdAt: string }>;
  } | null>(null);

  const visibleReviews = useMemo(
    () => (lowOnly ? reviews.filter((r) => r.rating <= 2) : reviews),
    [reviews, lowOnly]
  );

  async function handleDeleteReview(reviewId: string) {
    const res = await fetch(`/admin/reviews/${reviewId}`, { method: "DELETE" });
    if (res.ok) {
      setReviews((prev) => prev.filter((r) => r.id !== reviewId));
    }
  }

  async function inspectChat(roomId: string) {
    const res = await fetch(`/admin/chats/${roomId}`);
    if (res.ok) {
      setTranscript(await res.json());
    }
  }

  return (
    <AdminLayout
      title={lang === "ar" ? "التقييمات والأمان والإشراف" : "Reviews & Safety Moderation"}
      subtitle={
        lang === "ar"
          ? "تصفية التقييمات المنخفضة، حذف التقييمات المسيئة، وفحص سجل المحادثات"
          : "Filter low ratings, remove abusive reviews with automatic rating recalculation, and inspect trip chats"
      }
    >
      <Head title="Along Admin — Reviews & Moderation" />

      <div className="mb-4 flex items-center justify-between gap-2">
        <label className="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-[#DCE3EE] bg-white px-3.5 py-2 text-xs font-bold text-[#050412]">
          <input
            type="checkbox"
            checked={lowOnly}
            onChange={(e) => setLowOnly(e.target.checked)}
          />
          {lang === "ar" ? "إظهار التقييمات المنخفضة فقط (1–2 نجوم)" : "Low Ratings Only (1–2 Stars)"}
        </label>
      </div>

      <div className="grid grid-cols-1 gap-5 lg:grid-cols-3">
        {/* Reviews List */}
        <div className="space-y-3 lg:col-span-2">
          {visibleReviews.length === 0 ? (
            <div className="rounded-2xl border border-[#DCE3EE] bg-white p-6 text-center text-xs text-[#5E6878]">
              {lang === "ar" ? "لا توجد تقييمات مطابقة." : "No matching reviews."}
            </div>
          ) : (
            visibleReviews.map((rev) => (
              <div
                key={rev.id}
                className="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs"
              >
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <span
                      className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-extrabold ${
                        rev.rating <= 2
                          ? "bg-[#FEE2E2] text-[#DC2626]"
                          : "bg-[#DCFCE7] text-[#16A34A]"
                      }`}
                    >
                      <Star className="h-3 w-3 fill-current" />
                      {rev.rating}/5
                    </span>
                    <span className="text-xs font-bold text-[#050412]">
                      {rev.reviewer?.name} → {rev.reviewee?.name}
                    </span>
                  </div>
                  {rev.comment && (
                    <p className="mt-2 text-xs text-[#5E6878]">{rev.comment}</p>
                  )}
                  {rev.ride && (
                    <p className="mt-1 text-[11px] text-[#8E98A8]">
                      {rev.ride.originName} → {rev.ride.destName}
                    </p>
                  )}
                </div>
                <button
                  type="button"
                  onClick={() => handleDeleteReview(rev.id)}
                  className="inline-flex items-center gap-1 rounded-lg bg-[#FEE2E2] px-2.5 py-1.5 text-xs font-bold text-[#DC2626]"
                >
                  <Trash2 className="h-3.5 w-3.5" />
                  {lang === "ar" ? "حذف وإعادة الحساب" : "Delete & Recalc"}
                </button>
              </div>
            ))
          )}
        </div>

        {/* Read-Only Trip Chat Inspector */}
        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs">
          <div className="mb-3 flex items-center gap-2">
            <MessageSquare className="h-4 w-4 text-[#1E90FF]" />
            <h2 className="text-sm font-extrabold text-[#050412]">
              {lang === "ar" ? "فاحص محادثات الرحلات (للقراءة فقط)" : "Trip Chat Inspector (Read-Only)"}
            </h2>
          </div>
          {chatRooms.length === 0 ? (
            <p className="text-xs text-[#8E98A8]">
              {lang === "ar" ? "لا توجد غرف محادثة." : "No chat rooms yet."}
            </p>
          ) : (
            <div className="space-y-2">
              {chatRooms.map((room) => (
                <button
                  key={room.id}
                  type="button"
                  onClick={() => inspectChat(room.id)}
                  className="w-full rounded-xl border border-[#E9EEF5] p-3 text-start text-xs transition hover:border-[#1E90FF]"
                >
                  <p className="truncate font-bold text-[#050412]">{room.route}</p>
                  <p className="mt-0.5 text-[11px] text-[#5E6878]">
                    {room.driverName} ↔ {room.passengerName} ({room.messagesCount})
                  </p>
                </button>
              ))}
            </div>
          )}
        </div>
      </div>

      <AdminSlideOver
        open={Boolean(transcript)}
        title={transcript?.room.route ?? ""}
        subtitle={
          transcript
            ? `${transcript.room.driverName} ↔ ${transcript.room.passengerName}`
            : ""
        }
        onClose={() => setTranscript(null)}
      >
        {transcript && (
          <div className="space-y-2.5 text-xs">
            {transcript.messages.length === 0 ? (
              <p className="text-[#8E98A8]">No messages in this room.</p>
            ) : (
              transcript.messages.map((m) => (
                <div key={m.id} className="rounded-xl bg-[#F4F7FB] p-3">
                  <p className="font-bold text-[#1E90FF]">
                    {m.sender?.name ?? "System"}
                  </p>
                  <p className="mt-1 text-[#050412]">{m.content}</p>
                </div>
              ))
            )}
          </div>
        )}
      </AdminSlideOver>
    </AdminLayout>
  );
}

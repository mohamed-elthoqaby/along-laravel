import React from "react";
import { Head, Link } from "@inertiajs/react";
import {
  Banknote,
  CalendarCheck,
  Car,
  Clock,
  MapPin,
  ShieldCheck,
  Star,
  TrendingUp,
  Users,
} from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { useDirection } from "@/components/shell/DirectionContext";
import { formatCurrency, routeArrow, translatePlaceName } from "@/lib/i18n";

interface DashboardProps {
  metrics: {
    kpis: {
      totalUsers: number;
      pendingKycCount: number;
      bannedUsersCount: number;
      activeRidesCount: number;
      totalRidesCount: number;
      confirmedBookingsCount: number;
      totalBookingsCount: number;
      waitingStandbyCount: number;
      vehiclesCount: number;
      grossFareVolume: number;
      avgPlatformRating: number | null;
    };
    trend: Array<{ date: string; isoDate: string; rides: number; bookings: number }>;
    topRoutes: Array<{
      originName: string;
      destName: string;
      tripsCount: number;
      avgPrice: number;
    }>;
    pendingKycUsers: Array<{
      id: string;
      name: string;
      email: string;
      kycDocumentId: string | null;
      createdAt: string | null;
    }>;
    recentActivity: Array<{
      id: string;
      type: "ride" | "booking";
      title: string;
      actor: string;
      status: string;
      createdAt: string | null;
    }>;
  };
}

export default function AdminDashboard({ metrics }: DashboardProps) {
  const { lang } = useDirection();
  const { kpis, trend, topRoutes, pendingKycUsers, recentActivity } = metrics;

  const maxTrend = Math.max(
    1,
    ...trend.map((d) => Math.max(d.rides, d.bookings))
  );

  const statCards = [
    {
      label: lang === "ar" ? "إجمالي المستخدمين" : "Total Users",
      value: kpis.totalUsers,
      sub:
        kpis.bannedUsersCount > 0
          ? `${kpis.bannedUsersCount} ${lang === "ar" ? "محظور" : "banned"}`
          : lang === "ar"
            ? "الكل نشط"
            : "All active",
      icon: Users,
      accent: "bg-[#EBF5FF] text-[#1E90FF]",
    },
    {
      label: lang === "ar" ? "طلبات توثيق KYC" : "Pending KYC",
      value: kpis.pendingKycCount,
      sub: lang === "ar" ? "بانتظار المراجعة" : "Awaiting review",
      icon: ShieldCheck,
      accent:
        kpis.pendingKycCount > 0
          ? "bg-[#FEF3C7] text-[#D97706]"
          : "bg-[#DCFCE7] text-[#16A34A]",
    },
    {
      label: lang === "ar" ? "الرحلات النشطة" : "Active Rides",
      value: kpis.activeRidesCount,
      sub: `${kpis.totalRidesCount} ${lang === "ar" ? "إجمالي" : "total"}`,
      icon: MapPin,
      accent: "bg-[#DCFCE7] text-[#16A34A]",
    },
    {
      label: lang === "ar" ? "الحجوزات المؤكدة" : "Confirmed Bookings",
      value: kpis.confirmedBookingsCount,
      sub: `${kpis.waitingStandbyCount} ${lang === "ar" ? "قائمة انتظار" : "standby"}`,
      icon: CalendarCheck,
      accent: "bg-[#EBF5FF] text-[#1E90FF]",
    },
    {
      label: lang === "ar" ? "حجم الأجرة المتفق عليه" : "Agreed Fare Volume",
      value: formatCurrency(Math.round(kpis.grossFareVolume), lang),
      sub: `${kpis.vehiclesCount} ${lang === "ar" ? "سيارة مسجلة" : "vehicles"}`,
      icon: Banknote,
      accent: "bg-[#DCFCE7] text-[#16A34A]",
    },
    {
      label: lang === "ar" ? "متوسط تقييم المنصة" : "Platform Rating",
      value: kpis.avgPlatformRating !== null ? `${kpis.avgPlatformRating.toFixed(1)} ★` : "—",
      sub: lang === "ar" ? "تقييمات المجتمع" : "Community reviews",
      icon: Star,
      accent: "bg-[#FEF3C7] text-[#D97706]",
    },
  ];

  return (
    <AdminLayout
      title={lang === "ar" ? "نظرة عامة على المنصة" : "Platform Overview"}
      subtitle={
        lang === "ar"
          ? "مؤشرات الأداء الحية، اتجاهات الرحلات، وطابور التوثيق"
          : "Live operational metrics, 7-day trends, and moderation shortcuts"
      }
    >
      <Head title="Along Admin — Overview" />

      {/* 6 KPI Stat Cards */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
        {statCards.map((card) => {
          const Icon = card.icon;
          return (
            <div
              key={card.label}
              className="flex items-start justify-between rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs"
            >
              <div>
                <p className="text-xs font-bold text-[#5E6878]">{card.label}</p>
                <p className="mt-2 text-2xl font-extrabold text-[#050412]">
                  {card.value}
                </p>
                <p className="mt-1 text-xs font-medium text-[#8E98A8]">{card.sub}</p>
              </div>
              <div
                className={`flex h-11 w-11 items-center justify-center rounded-xl ${card.accent}`}
              >
                <Icon className="h-5 w-5" />
              </div>
            </div>
          );
        })}
      </div>

      {/* 7-Day Trend Chart + Top Routes */}
      <div className="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs lg:col-span-2">
          <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div className="flex items-center gap-2">
              <TrendingUp className="h-4 w-4 text-[#1E90FF]" />
              <h2 className="text-sm font-extrabold text-[#050412]">
                {lang === "ar"
                  ? "الرحلات والحجوزات (آخر 7 أيام)"
                  : "Rides & Bookings (Last 7 Days)"}
              </h2>
            </div>
            <div className="flex items-center gap-4 text-xs font-bold">
              <span className="inline-flex items-center gap-1.5 text-[#1E90FF]">
                <span className="h-2.5 w-2.5 rounded-full bg-[#1E90FF]" />
                {lang === "ar" ? "الرحلات" : "Rides"}
              </span>
              <span className="inline-flex items-center gap-1.5 text-[#16A34A]">
                <span className="h-2.5 w-2.5 rounded-full bg-[#16A34A]" />
                {lang === "ar" ? "الحجوزات" : "Bookings"}
              </span>
            </div>
          </div>

          {/* Lightweight RTL-Safe SVG Bar Chart */}
          <div dir="ltr" className="w-full overflow-x-auto">
            <svg viewBox="0 0 560 190" className="h-48 w-full min-w-[320px]">
              {trend.map((d, idx) => {
                const x = 24 + idx * 76;
                const rideH = Math.max(4, Math.round((d.rides / maxTrend) * 120));
                const bookH = Math.max(4, Math.round((d.bookings / maxTrend) * 120));
                return (
                  <g key={d.isoDate}>
                    <rect
                      x={x}
                      y={145 - rideH}
                      width="20"
                      height={rideH}
                      rx="5"
                      fill="#1E90FF"
                    />
                    <rect
                      x={x + 24}
                      y={145 - bookH}
                      width="20"
                      height={bookH}
                      rx="5"
                      fill="#16A34A"
                    />
                    <text
                      x={x + 22}
                      y="170"
                      textAnchor="middle"
                      fontSize="11"
                      fill="#5E6878"
                      fontWeight="600"
                    >
                      {d.date}
                    </text>
                  </g>
                );
              })}
            </svg>
          </div>
        </div>

        {/* Top Active Egyptian Routes */}
        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center gap-2">
            <Car className="h-4 w-4 text-[#1E90FF]" />
            <h2 className="text-sm font-extrabold text-[#050412]">
              {lang === "ar" ? "أكثر المسارات نشاطاً" : "Top Active Routes"}
            </h2>
          </div>
          <div className="space-y-3">
            {topRoutes.length === 0 ? (
              <p className="text-xs text-[#5E6878]">
                {lang === "ar" ? "لا توجد مسارات بعد." : "No routes yet."}
              </p>
            ) : (
              topRoutes.map((r, i) => (
                <div
                  key={`${r.originName}-${r.destName}-${i}`}
                  className="flex items-center justify-between gap-2 rounded-xl bg-[#F4F7FB] px-3 py-2.5 text-xs"
                >
                  <div className="min-w-0">
                    <p className="truncate font-bold text-[#050412]">
                      {translatePlaceName(r.originName, lang)} {routeArrow(lang)}{" "}
                      {translatePlaceName(r.destName, lang)}
                    </p>
                    <p className="text-[11px] text-[#5E6878]">
                      {r.tripsCount} {lang === "ar" ? "رحلات" : "rides"}
                    </p>
                  </div>
                  <span className="shrink-0 rounded-full bg-white px-2.5 py-1 font-extrabold text-[#1E90FF] shadow-2xs">
                    {formatCurrency(r.avgPrice, lang)}
                  </span>
                </div>
              ))
            )}
          </div>
        </div>
      </div>

      {/* Pending KYC Quick Queue + Recent Activity */}
      <div className="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center justify-between">
            <h2 className="text-sm font-extrabold text-[#050412]">
              {lang === "ar" ? "طابور توثيق الهوية (KYC)" : "Pending KYC Quick Queue"}
            </h2>
            <Link
              href="/admin/users?filter=pending_kyc"
              className="text-xs font-bold text-[#1E90FF] hover:underline"
            >
              {lang === "ar" ? "عرض الكل" : "View all"}
            </Link>
          </div>
          {pendingKycUsers.length === 0 ? (
            <p className="rounded-xl bg-[#DCFCE7] p-3 text-xs font-semibold text-[#16A34A]">
              {lang === "ar"
                ? "لا توجد طلبات توثيق معلّقة حالياً."
                : "All caught up! No pending KYC reviews."}
            </p>
          ) : (
            <div className="space-y-2.5">
              {pendingKycUsers.map((u) => (
                <div
                  key={u.id}
                  className="flex items-center justify-between gap-2 rounded-xl border border-[#E9EEF5] p-3 text-xs"
                >
                  <div className="min-w-0">
                    <p className="truncate font-bold text-[#050412]">{u.name}</p>
                    <p className="truncate text-[#5E6878]">{u.email}</p>
                  </div>
                  <Link
                    href="/admin/users?filter=pending_kyc"
                    className="shrink-0 rounded-lg bg-[#FEF3C7] px-2.5 py-1 font-bold text-[#D97706]"
                  >
                    {lang === "ar" ? "مراجعة" : "Review"}
                  </Link>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="rounded-2xl border border-[#DCE3EE] bg-white p-5 shadow-xs">
          <div className="mb-4 flex items-center gap-2">
            <Clock className="h-4 w-4 text-[#1E90FF]" />
            <h2 className="text-sm font-extrabold text-[#050412]">
              {lang === "ar" ? "آخر الأنشطة" : "Recent Platform Activity"}
            </h2>
          </div>
          <div className="space-y-2.5">
            {recentActivity.map((act) => (
              <div
                key={act.id}
                className="flex items-center justify-between gap-2 rounded-xl bg-[#F4F7FB] px-3 py-2.5 text-xs"
              >
                <div className="min-w-0">
                  <p className="truncate font-bold text-[#050412]">{act.title}</p>
                  <p className="text-[11px] text-[#5E6878]">{act.actor}</p>
                </div>
                <span className="shrink-0 rounded-full bg-white px-2.5 py-0.5 text-[10px] font-bold text-[#050412]">
                  {act.status}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </AdminLayout>
  );
}

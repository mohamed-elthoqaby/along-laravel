import React, { useState } from "react";
import { Link, usePage } from "@inertiajs/react";
import {
  ArrowLeft,
  CalendarCheck,
  Car,
  LayoutDashboard,
  MapPin,
  Menu,
  Search,
  ShieldAlert,
  Users,
  X,
} from "lucide-react";
import { AlongLogo } from "@/components/ui/AlongLogo";
import { useDirection } from "@/components/shell/DirectionContext";

interface AdminLayoutProps {
  title: string;
  subtitle?: string;
  searchValue?: string;
  onSearchChange?: (val: string) => void;
  searchPlaceholder?: string;
  badges?: { pendingKyc?: number; activeRides?: number };
  children: React.ReactNode;
}

export function AdminLayout({
  title,
  subtitle,
  searchValue,
  onSearchChange,
  searchPlaceholder,
  badges,
  children,
}: AdminLayoutProps) {
  const { url, props } = usePage<{
    auth?: { user?: { name?: string; fullName?: string; email?: string } | null };
    adminBadges?: { pendingKyc?: number; activeRides?: number };
  }>();
  const { lang, isRTL, toggleDirection } = useDirection();
  const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

  const pathname = (url || "/admin").split("?")[0];
  const adminUser = props.auth?.user;
  const pendingKyc = badges?.pendingKyc ?? props.adminBadges?.pendingKyc ?? 0;

  const navItems = [
    {
      href: "/admin",
      label: lang === "ar" ? "نظرة عامة" : "Overview",
      icon: LayoutDashboard,
      exact: true,
    },
    {
      href: "/admin/users",
      label: lang === "ar" ? "المستخدمون والتوثيق" : "Users & KYC",
      icon: Users,
      badge: pendingKyc > 0 ? pendingKyc : undefined,
    },
    {
      href: "/admin/rides",
      label: lang === "ar" ? "الرحلات" : "Rides & Live Ops",
      icon: MapPin,
    },
    {
      href: "/admin/bookings",
      label: lang === "ar" ? "الحجوزات والانتظار" : "Bookings & Standby",
      icon: CalendarCheck,
    },
    {
      href: "/admin/vehicles",
      label: lang === "ar" ? "السيارات" : "Vehicles",
      icon: Car,
    },
    {
      href: "/admin/reviews",
      label: lang === "ar" ? "التقييمات والأمان" : "Reviews & Moderation",
      icon: ShieldAlert,
    },
  ];

  const isActive = (href: string, exact?: boolean) =>
    exact ? pathname === href : pathname.startsWith(href);

  const sidebarContent = (
    <div className="flex h-full flex-col bg-[#050412] text-white">
      <div className="flex items-center justify-between border-b border-white/10 px-5 py-4">
        <div className="flex items-center gap-2.5">
          <AlongLogo size={34} showWordmark={false} />
          <div>
            <p className="text-sm font-extrabold tracking-tight text-white">Along Admin</p>
            <p className="text-[11px] font-medium text-[#8DCCFF]">
              {lang === "ar" ? "لوحة التحكم والعمليات" : "Operations Console"}
            </p>
          </div>
        </div>
        <button
          type="button"
          onClick={() => setMobileMenuOpen(false)}
          className="rounded-lg p-1.5 text-white/70 hover:bg-white/10 lg:hidden"
          aria-label="Close sidebar"
        >
          <X className="h-5 w-5" />
        </button>
      </div>

      <nav className="flex-1 space-y-1.5 overflow-y-auto px-3 py-4">
        {navItems.map((item) => {
          const Icon = item.icon;
          const active = isActive(item.href, item.exact);
          return (
            <Link
              key={item.href}
              href={item.href}
              onClick={() => setMobileMenuOpen(false)}
              className={`flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm font-semibold transition ${
                active
                  ? "bg-[#1E90FF] text-white shadow-[0_6px_18px_rgba(30,144,255,0.35)]"
                  : "text-white/75 hover:bg-white/8 hover:text-white"
              }`}
            >
              <span className="flex items-center gap-3">
                <Icon className="h-4 w-4 shrink-0" />
                <span>{item.label}</span>
              </span>
              {item.badge !== undefined && (
                <span
                  className={`rounded-full px-2 py-0.5 text-[10px] font-extrabold ${
                    active ? "bg-white text-[#1E90FF]" : "bg-[#D97706] text-white"
                  }`}
                >
                  {item.badge}
                </span>
              )}
            </Link>
          );
        })}
      </nav>

      <div className="border-t border-white/10 p-4">
        <Link
          href="/"
          className="flex w-full items-center justify-center gap-2 rounded-xl border border-white/15 bg-white/8 px-3 py-2.5 text-xs font-bold text-[#8DCCFF] transition hover:bg-white/15 hover:text-white"
        >
          <ArrowLeft className={`h-4 w-4 ${isRTL ? "rotate-180" : ""}`} />
          <span>{lang === "ar" ? "العودة للتطبيق" : "Back to App"}</span>
        </Link>
      </div>
    </div>
  );

  return (
    <div className="flex min-h-[100dvh] w-full bg-[#F4F7FB] text-[#050412]">
      {/* Desktop Fixed 260px Sidebar */}
      <aside className="sticky top-0 hidden h-[100dvh] w-[260px] shrink-0 lg:block">
        {sidebarContent}
      </aside>

      {/* Mobile Collapsible Drawer */}
      {mobileMenuOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden">
          <div
            className="fixed inset-0 bg-[#050412]/55 backdrop-blur-xs"
            onClick={() => setMobileMenuOpen(false)}
          />
          <div className="relative z-10 h-full w-[260px] max-w-[82vw] shadow-2xl">
            {sidebarContent}
          </div>
        </div>
      )}

      {/* Main Console Column */}
      <div className="flex min-w-0 flex-1 flex-col">
        {/* Sticky Topbar */}
        <header className="sticky top-0 z-30 border-b border-[#DCE3EE] bg-white/95 backdrop-blur">
          <div className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 lg:px-6">
            <div className="flex items-center gap-2.5">
              <button
                type="button"
                onClick={() => setMobileMenuOpen(true)}
                className="flex h-9 w-9 items-center justify-center rounded-xl border border-[#DCE3EE] bg-white text-[#050412] lg:hidden"
                aria-label="Open admin menu"
              >
                <Menu className="h-5 w-5" />
              </button>
              <div>
                <h1 className="text-base font-extrabold text-[#050412] sm:text-lg">
                  {title}
                </h1>
                {subtitle && (
                  <p className="hidden text-xs text-[#5E6878] sm:block">{subtitle}</p>
                )}
              </div>
            </div>

            <div className="flex items-center gap-2">
              {onSearchChange && (
                <div className="relative hidden md:block">
                  <Search className="pointer-events-none absolute top-1/2 start-3 h-4 w-4 -translate-y-1/2 text-[#8E98A8]" />
                  <input
                    type="text"
                    value={searchValue ?? ""}
                    onChange={(e) => onSearchChange(e.target.value)}
                    placeholder={
                      searchPlaceholder ?? (lang === "ar" ? "بحث سريع..." : "Quick search...")
                    }
                    className="w-56 rounded-xl border border-[#DCE3EE] bg-[#F4F7FB] py-1.5 pe-3 ps-9 text-xs text-[#050412] outline-none focus:border-[#1E90FF] focus:bg-white"
                  />
                </div>
              )}

              <button
                type="button"
                onClick={toggleDirection}
                className="rounded-xl border border-[#DCE3EE] bg-[#F4F7FB] px-2.5 py-1.5 text-xs font-extrabold text-[#050412] hover:border-[#1E90FF] hover:text-[#1E90FF]"
              >
                {lang === "ar" ? "EN" : "AR"}
              </button>

              <Link
                href="/"
                className="inline-flex items-center gap-1.5 rounded-xl bg-[#050412] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#1E90FF]"
              >
                <ArrowLeft className={`h-3.5 w-3.5 ${isRTL ? "rotate-180" : ""}`} />
                <span className="hidden sm:inline">
                  {lang === "ar" ? "العودة للتطبيق" : "Back to App"}
                </span>
              </Link>

              {adminUser && (
                <div className="hidden items-center gap-2 rounded-xl border border-[#DCE3EE] bg-[#F4F7FB] px-2.5 py-1 sm:flex">
                  <span className="flex h-6 w-6 items-center justify-center rounded-full bg-[#1E90FF] text-[10px] font-extrabold text-white">
                    {(adminUser.name || adminUser.fullName || "A").slice(0, 1).toUpperCase()}
                  </span>
                  <span className="max-w-[110px] truncate text-xs font-bold text-[#050412]">
                    {adminUser.name || adminUser.fullName}
                  </span>
                </div>
              )}
            </div>
          </div>

          {/* Mobile Horizontally Scrollable Section Tabs */}
          <div className="no-scrollbar flex gap-1.5 overflow-x-auto border-t border-[#E9EEF5] px-4 py-2 lg:hidden">
            {navItems.map((item) => {
              const active = isActive(item.href, item.exact);
              return (
                <Link
                  key={item.href}
                  href={item.href}
                  className={`inline-flex shrink-0 items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-bold transition ${
                    active
                      ? "bg-[#1E90FF] text-white"
                      : "bg-[#F4F7FB] text-[#5E6878]"
                  }`}
                >
                  <span>{item.label}</span>
                  {item.badge !== undefined && (
                    <span className="rounded-full bg-[#D97706] px-1.5 text-[10px] text-white">
                      {item.badge}
                    </span>
                  )}
                </Link>
              );
            })}
          </div>
        </header>

        {/* Page Content */}
        <main className="mx-auto w-full max-w-7xl flex-1 p-4 lg:p-6">
          {children}
        </main>
      </div>
    </div>
  );
}

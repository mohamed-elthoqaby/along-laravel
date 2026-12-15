import React, { useMemo, useState } from "react";
import { Head, router, usePage } from "@inertiajs/react";
import {
  Ban,
  Car,
  CheckCircle2,
  Eye,
  Shield,
  ShieldCheck,
  Star,
  XCircle,
} from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { AdminSlideOver } from "@/components/admin/AdminSlideOver";
import { useDirection } from "@/components/shell/DirectionContext";
import { translateKycStatus, translateRole } from "@/lib/i18n";

interface AdminUserItem {
  id: string;
  name: string;
  email: string;
  phone: string | null;
  role: "PASSENGER" | "DRIVER" | "ADMIN";
  kycStatus: "UNVERIFIED" | "PENDING" | "VERIFIED";
  kycDocumentId?: string | null;
  isBanned: boolean;
  averageRating: number | null;
  hasVehicle: boolean;
}

interface UsersProps {
  users: AdminUserItem[];
  filters: { search: string; filter: string };
}

export default function AdminUsers({ users: initialUsers, filters }: UsersProps) {
  const { props } = usePage<{ auth?: { user?: { id?: string } | null } }>();
  const currentAdminId = String(props.auth?.user?.id ?? "");
  const { lang } = useDirection();

  const [users, setUsers] = useState<AdminUserItem[]>(initialUsers);
  const [search, setSearch] = useState(filters.search || "");
  const [activeTab, setActiveTab] = useState(filters.filter || "all");
  const [error, setError] = useState<string | null>(null);
  const [confirmBanId, setConfirmBanId] = useState<string | null>(null);
  const [inspectData, setInspectData] = useState<{
    user: AdminUserItem;
    vehicles: Array<{ id: string; make: string; model: string; color: string; plateNumber: string }>;
    rides: Array<{ id: string; originName: string; destName: string; status: string }>;
    bookings: Array<{ id: string; status: string; pickupStage: string }>;
  } | null>(null);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    return users.filter((u) => {
      if (activeTab === "pending_kyc" && u.kycStatus !== "PENDING") return false;
      if (activeTab === "verified" && u.kycStatus !== "VERIFIED") return false;
      if (activeTab === "banned" && !u.isBanned) return false;
      if (activeTab === "admins" && u.role !== "ADMIN") return false;
      if (!q) return true;
      return (
        u.name.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q) ||
        (u.phone || "").toLowerCase().includes(q)
      );
    });
  }, [users, search, activeTab]);

  async function handleKyc(userId: string, kycStatus: "VERIFIED" | "UNVERIFIED") {
    setError(null);
    const res = await fetch(`/admin/users/${userId}/kyc`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ kycStatus }),
    });
    const data = await res.json();
    if (!res.ok) {
      setError(data.message || data.error || "Failed to update KYC");
      return;
    }
    setUsers((prev) => prev.map((u) => (u.id === userId ? { ...u, ...data.user } : u)));
  }

  async function handleBan(userId: string, isBanned: boolean) {
    setError(null);
    const res = await fetch(`/admin/users/${userId}/ban`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ isBanned }),
    });
    const data = await res.json();
    setConfirmBanId(null);
    if (!res.ok) {
      setError(data.message || data.error || "Failed to update ban status");
      return;
    }
    setUsers((prev) => prev.map((u) => (u.id === userId ? { ...u, ...data.user } : u)));
  }

  async function handleToggleAdmin(user: AdminUserItem) {
    setError(null);
    const nextRole = user.role === "ADMIN" ? "PASSENGER" : "ADMIN";
    const res = await fetch(`/admin/users/${user.id}/role`, {
      method: "PATCH",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ role: nextRole }),
    });
    const data = await res.json();
    if (!res.ok) {
      setError(data.message || data.error || "Failed to update role");
      return;
    }
    setUsers((prev) => prev.map((u) => (u.id === user.id ? { ...u, ...data.user } : u)));
  }

  async function openInspect(userId: string) {
    const res = await fetch(`/admin/users/${userId}`);
    if (res.ok) {
      setInspectData(await res.json());
    }
  }

  const tabs = [
    { key: "all", label: lang === "ar" ? "الكل" : "All" },
    { key: "pending_kyc", label: lang === "ar" ? "توثيق معلّق" : "Pending KYC" },
    { key: "verified", label: lang === "ar" ? "موثّقون" : "Verified" },
    { key: "banned", label: lang === "ar" ? "محظورون" : "Banned" },
    { key: "admins", label: lang === "ar" ? "المشرفون" : "Admins" },
  ];

  return (
    <AdminLayout
      title={lang === "ar" ? "المستخدمون وتوثيق الهوية" : "Users & KYC Management"}
      subtitle={
        lang === "ar"
          ? "مراجعة طلبات التوثيق، إدارة الصلاحيات، والحظر الفوري"
          : "Approve KYC documents, inspect profiles, manage roles, and enforce bans"
      }
      searchValue={search}
      onSearchChange={setSearch}
      searchPlaceholder={lang === "ar" ? "ابحث بالاسم أو البريد أو الهاتف..." : "Search name, email, phone..."}
    >
      <Head title="Along Admin — Users & KYC" />

      {error && (
        <div className="mb-4 rounded-xl bg-[#FEE2E2] px-4 py-3 text-xs font-bold text-[#DC2626]">
          {error}
        </div>
      )}

      {/* Filter Tabs */}
      <div className="mb-4 flex flex-wrap gap-2">
        {tabs.map((tab) => (
          <button
            key={tab.key}
            type="button"
            onClick={() => {
              setActiveTab(tab.key);
              router.get(
                "/admin/users",
                { filter: tab.key, search },
                { preserveState: true, replace: true }
              );
            }}
            className={`rounded-xl px-3.5 py-2 text-xs font-bold transition ${
              activeTab === tab.key
                ? "bg-[#1E90FF] text-white"
                : "border border-[#DCE3EE] bg-white text-[#5E6878] hover:text-[#050412]"
            }`}
          >
            {tab.label}
          </button>
        ))}
      </div>

      {/* Desktop Table */}
      <div className="hidden overflow-hidden rounded-2xl border border-[#DCE3EE] bg-white shadow-xs lg:block">
        <table className="w-full text-start text-xs">
          <thead className="border-b border-[#DCE3EE] bg-[#F4F7FB] text-[#5E6878]">
            <tr>
              <th className="p-3.5 text-start">{lang === "ar" ? "المستخدم" : "User"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "الدور والسيارة" : "Role & Vehicle"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "التوثيق (KYC)" : "KYC Status"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "الحالة" : "Account"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "الإجراءات" : "Actions"}</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[#E9EEF5]">
            {filtered.map((u) => {
              const isSelf = String(u.id) === currentAdminId;
              return (
                <tr key={u.id} className="hover:bg-[#F9FBFD]">
                  <td className="p-3.5">
                    <p className="font-bold text-[#050412]">{u.name}</p>
                    <p className="text-[11px] text-[#5E6878]">{u.email}</p>
                    {u.phone && <p className="text-[11px] text-[#8E98A8]">{u.phone}</p>}
                  </td>
                  <td className="p-3.5">
                    <div className="flex flex-wrap items-center gap-1.5">
                      <span className="rounded-full bg-[#EBF5FF] px-2 py-0.5 font-bold text-[#1E90FF]">
                        {translateRole(u.role, lang)}
                      </span>
                      {u.hasVehicle && (
                        <span className="inline-flex items-center gap-1 rounded-full bg-[#DCFCE7] px-2 py-0.5 text-[10px] font-bold text-[#16A34A]">
                          <Car className="h-3 w-3" />
                          {lang === "ar" ? "لديه سيارة" : "Vehicle"}
                        </span>
                      )}
                      {u.averageRating !== null && (
                        <span className="inline-flex items-center gap-0.5 font-bold text-[#D97706]">
                          <Star className="h-3 w-3 fill-current" />
                          {u.averageRating.toFixed(1)}
                        </span>
                      )}
                    </div>
                  </td>
                  <td className="p-3.5">
                    <span
                      className={`rounded-full px-2.5 py-0.5 font-bold ${
                        u.kycStatus === "VERIFIED"
                          ? "bg-[#DCFCE7] text-[#16A34A]"
                          : u.kycStatus === "PENDING"
                            ? "bg-[#FEF3C7] text-[#D97706]"
                            : "bg-[#E9EEF5] text-[#5E6878]"
                      }`}
                    >
                      {translateKycStatus(u.kycStatus, lang)}
                    </span>
                  </td>
                  <td className="p-3.5">
                    <span
                      className={`rounded-full px-2.5 py-0.5 font-bold ${
                        u.isBanned
                          ? "bg-[#FEE2E2] text-[#DC2626]"
                          : "bg-[#DCFCE7] text-[#16A34A]"
                      }`}
                    >
                      {u.isBanned
                        ? lang === "ar"
                          ? "محظور"
                          : "Banned"
                        : lang === "ar"
                          ? "نشط"
                          : "Active"}
                    </span>
                  </td>
                  <td className="p-3.5">
                    <div className="flex flex-wrap items-center gap-1.5">
                      <button
                        type="button"
                        onClick={() => openInspect(u.id)}
                        className="inline-flex items-center gap-1 rounded-lg border border-[#DCE3EE] bg-white px-2.5 py-1 font-bold text-[#050412] hover:border-[#1E90FF] hover:text-[#1E90FF]"
                      >
                        <Eye className="h-3.5 w-3.5" />
                        {lang === "ar" ? "فحص" : "Inspect"}
                      </button>

                      {u.kycStatus !== "VERIFIED" && (
                        <button
                          type="button"
                          onClick={() => handleKyc(u.id, "VERIFIED")}
                          className="inline-flex items-center gap-1 rounded-lg bg-[#DCFCE7] px-2.5 py-1 font-bold text-[#16A34A]"
                        >
                          <CheckCircle2 className="h-3.5 w-3.5" />
                          {lang === "ar" ? "توثيق" : "Approve"}
                        </button>
                      )}
                      {u.kycStatus === "PENDING" && (
                        <button
                          type="button"
                          onClick={() => handleKyc(u.id, "UNVERIFIED")}
                          className="inline-flex items-center gap-1 rounded-lg bg-[#FEF3C7] px-2.5 py-1 font-bold text-[#D97706]"
                        >
                          <XCircle className="h-3.5 w-3.5" />
                          {lang === "ar" ? "رفض" : "Reject"}
                        </button>
                      )}

                      {!isSelf && (
                        <>
                          <button
                            type="button"
                            onClick={() => handleToggleAdmin(u)}
                            className="inline-flex items-center gap-1 rounded-lg bg-[#EBF5FF] px-2.5 py-1 font-bold text-[#1E90FF]"
                          >
                            <Shield className="h-3.5 w-3.5" />
                            {u.role === "ADMIN"
                              ? lang === "ar"
                                ? "إزالة مشرف"
                                : "Demote"
                              : lang === "ar"
                                ? "ترقية مشرف"
                                : "Make Admin"}
                          </button>

                          {confirmBanId === u.id ? (
                            <button
                              type="button"
                              onClick={() => handleBan(u.id, !u.isBanned)}
                              className="rounded-lg bg-[#DC2626] px-2.5 py-1 font-bold text-white"
                            >
                              {lang === "ar" ? "تأكيد؟" : "Confirm?"}
                            </button>
                          ) : (
                            <button
                              type="button"
                              onClick={() => setConfirmBanId(u.id)}
                              className="inline-flex items-center gap-1 rounded-lg bg-[#FEE2E2] px-2.5 py-1 font-bold text-[#DC2626]"
                            >
                              <Ban className="h-3.5 w-3.5" />
                              {u.isBanned
                                ? lang === "ar"
                                  ? "فك الحظر"
                                  : "Unban"
                                : lang === "ar"
                                  ? "حظر"
                                  : "Ban"}
                            </button>
                          )}
                        </>
                      )}
                    </div>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {/* Mobile Stacked Cards */}
      <div className="space-y-3 lg:hidden">
        {filtered.map((u) => {
          const isSelf = String(u.id) === currentAdminId;
          return (
            <div
              key={u.id}
              className="rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs"
            >
              <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                  <p className="truncate text-sm font-extrabold text-[#050412]">{u.name}</p>
                  <p className="truncate text-xs text-[#5E6878]">{u.email}</p>
                </div>
                <span
                  className={`shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                    u.isBanned
                      ? "bg-[#FEE2E2] text-[#DC2626]"
                      : "bg-[#DCFCE7] text-[#16A34A]"
                  }`}
                >
                  {u.isBanned ? (lang === "ar" ? "محظور" : "Banned") : lang === "ar" ? "نشط" : "Active"}
                </span>
              </div>

              <div className="mt-2.5 flex flex-wrap gap-1.5 text-[11px]">
                <span className="rounded-full bg-[#EBF5FF] px-2 py-0.5 font-bold text-[#1E90FF]">
                  {translateRole(u.role, lang)}
                </span>
                <span className="rounded-full bg-[#FEF3C7] px-2 py-0.5 font-bold text-[#D97706]">
                  {translateKycStatus(u.kycStatus, lang)}
                </span>
              </div>

              <div className="mt-3 flex flex-wrap gap-1.5 text-xs">
                <button
                  type="button"
                  onClick={() => openInspect(u.id)}
                  className="rounded-lg border border-[#DCE3EE] px-2.5 py-1.5 font-bold text-[#050412]"
                >
                  {lang === "ar" ? "فحص" : "Inspect"}
                </button>
                {u.kycStatus !== "VERIFIED" && (
                  <button
                    type="button"
                    onClick={() => handleKyc(u.id, "VERIFIED")}
                    className="rounded-lg bg-[#DCFCE7] px-2.5 py-1.5 font-bold text-[#16A34A]"
                  >
                    {lang === "ar" ? "قبول KYC" : "Approve KYC"}
                  </button>
                )}
                {!isSelf && (
                  <button
                    type="button"
                    onClick={() => handleBan(u.id, !u.isBanned)}
                    className="rounded-lg bg-[#FEE2E2] px-2.5 py-1.5 font-bold text-[#DC2626]"
                  >
                    {u.isBanned ? (lang === "ar" ? "فك الحظر" : "Unban") : lang === "ar" ? "حظر" : "Ban"}
                  </button>
                )}
              </div>
            </div>
          );
        })}
      </div>

      {/* User Inspection Slide-Over */}
      <AdminSlideOver
        open={Boolean(inspectData)}
        title={inspectData?.user.name ?? ""}
        subtitle={inspectData?.user.email}
        onClose={() => setInspectData(null)}
      >
        {inspectData && (
          <div className="space-y-4 text-xs">
            <div className="rounded-xl bg-[#F4F7FB] p-3.5">
              <p className="font-bold text-[#050412]">
                <ShieldCheck className="me-1 inline h-4 w-4 text-[#1E90FF]" />
                KYC: {translateKycStatus(inspectData.user.kycStatus, lang)}
              </p>
              {inspectData.user.kycDocumentId && (
                <p className="mt-1 text-[#5E6878]">ID: {inspectData.user.kycDocumentId}</p>
              )}
            </div>

            <div>
              <h3 className="mb-2 font-extrabold text-[#050412]">
                {lang === "ar" ? "السيارات" : "Vehicles"} ({inspectData.vehicles.length})
              </h3>
              {inspectData.vehicles.length === 0 ? (
                <p className="text-[#8E98A8]">{lang === "ar" ? "لا توجد سيارات مسجلة." : "No vehicles."}</p>
              ) : (
                <div className="space-y-2">
                  {inspectData.vehicles.map((v) => (
                    <div key={v.id} className="rounded-xl border border-[#DCE3EE] p-3">
                      <p className="font-bold text-[#050412]">
                        {v.make} {v.model} ({v.color})
                      </p>
                      <p className="text-[#5E6878]">{v.plateNumber}</p>
                    </div>
                  ))}
                </div>
              )}
            </div>

            <div>
              <h3 className="mb-2 font-extrabold text-[#050412]">
                {lang === "ar" ? "الرحلات المنشورة" : "Published Rides"} ({inspectData.rides.length})
              </h3>
              <div className="space-y-1.5">
                {inspectData.rides.map((r) => (
                  <div key={r.id} className="flex justify-between rounded-xl bg-[#F4F7FB] p-2.5">
                    <span className="font-semibold text-[#050412]">
                      {r.originName} → {r.destName}
                    </span>
                    <span className="font-bold text-[#1E90FF]">{r.status}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>
        )}
      </AdminSlideOver>
    </AdminLayout>
  );
}

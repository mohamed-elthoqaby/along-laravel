import React, { useMemo, useState } from "react";
import { Head } from "@inertiajs/react";
import { Car, Trash2 } from "lucide-react";
import { AdminLayout } from "@/Layouts/AdminLayout";
import { useDirection } from "@/components/shell/DirectionContext";

interface AdminVehicleItem {
  id: string;
  make: string;
  model: string;
  year: number;
  color: string;
  plateNumber: string;
  maxSeats: number;
  trunkCapacityUnits: number;
  owner?: { id: string; name: string; email: string } | null;
}

interface VehiclesProps {
  vehicles: AdminVehicleItem[];
  filters: { search: string };
}

export default function AdminVehicles({
  vehicles: initialVehicles,
  filters,
}: VehiclesProps) {
  const { lang } = useDirection();
  const [vehicles, setVehicles] = useState<AdminVehicleItem[]>(initialVehicles);
  const [search, setSearch] = useState(filters.search || "");
  const [confirmDeleteId, setConfirmDeleteId] = useState<string | null>(null);

  const filtered = useMemo(() => {
    const q = search.trim().toLowerCase();
    if (!q) return vehicles;
    return vehicles.filter(
      (v) =>
        v.make.toLowerCase().includes(q) ||
        v.model.toLowerCase().includes(q) ||
        v.plateNumber.toLowerCase().includes(q) ||
        (v.owner?.name || "").toLowerCase().includes(q)
    );
  }, [vehicles, search]);

  async function handleDelete(vehicleId: string) {
    const res = await fetch(`/admin/vehicles/${vehicleId}`, { method: "DELETE" });
    setConfirmDeleteId(null);
    if (res.ok) {
      setVehicles((prev) => prev.filter((v) => v.id !== vehicleId));
    }
  }

  return (
    <AdminLayout
      title={lang === "ar" ? "سجل السيارات" : "Vehicle Registry"}
      subtitle={
        lang === "ar"
          ? "فحص السيارات المسجلة وحذف السيارات المخالفة لإعادة تفعيل بوابة السيارة"
          : "Inspect registered vehicles; deleting a vehicle re-engages the owner's Publish Ride gate"
      }
      searchValue={search}
      onSearchChange={setSearch}
      searchPlaceholder={lang === "ar" ? "ابحث بالماركة أو اللوحة أو المالك..." : "Search make, plate, owner..."}
    >
      <Head title="Along Admin — Vehicles" />

      <div className="hidden overflow-hidden rounded-2xl border border-[#DCE3EE] bg-white shadow-xs lg:block">
        <table className="w-full text-start text-xs">
          <thead className="border-b border-[#DCE3EE] bg-[#F4F7FB] text-[#5E6878]">
            <tr>
              <th className="p-3.5 text-start">{lang === "ar" ? "السيارة" : "Vehicle"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "المالك" : "Owner"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "اللوحة" : "Plate"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "السعة" : "Capacity"}</th>
              <th className="p-3.5 text-start">{lang === "ar" ? "إجراء" : "Action"}</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-[#E9EEF5]">
            {filtered.map((v) => (
              <tr key={v.id} className="hover:bg-[#F9FBFD]">
                <td className="p-3.5 font-bold text-[#050412]">
                  <Car className="me-1.5 inline h-4 w-4 text-[#1E90FF]" />
                  {v.make} {v.model} ({v.year}) · {v.color}
                </td>
                <td className="p-3.5">
                  <p className="font-semibold text-[#050412]">{v.owner?.name}</p>
                  <p className="text-[11px] text-[#5E6878]">{v.owner?.email}</p>
                </td>
                <td className="p-3.5 font-mono font-bold text-[#050412]">{v.plateNumber}</td>
                <td className="p-3.5 text-[#5E6878]">
                  {v.maxSeats} {lang === "ar" ? "مقاعد" : "seats"} · {v.trunkCapacityUnits}{" "}
                  {lang === "ar" ? "وحدات شنطة" : "trunk units"}
                </td>
                <td className="p-3.5">
                  {confirmDeleteId === v.id ? (
                    <button
                      type="button"
                      onClick={() => handleDelete(v.id)}
                      className="rounded-lg bg-[#DC2626] px-2.5 py-1 font-bold text-white"
                    >
                      {lang === "ar" ? "تأكيد الحذف (قفل النشر)" : "Confirm Delete"}
                    </button>
                  ) : (
                    <button
                      type="button"
                      onClick={() => setConfirmDeleteId(v.id)}
                      className="inline-flex items-center gap-1 rounded-lg bg-[#FEE2E2] px-2.5 py-1 font-bold text-[#DC2626]"
                    >
                      <Trash2 className="h-3.5 w-3.5" />
                      {lang === "ar" ? "حذف" : "Delete"}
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
        {filtered.map((v) => (
          <div key={v.id} className="rounded-2xl border border-[#DCE3EE] bg-white p-4 shadow-xs">
            <p className="text-sm font-extrabold text-[#050412]">
              {v.make} {v.model} ({v.year})
            </p>
            <p className="mt-1 text-xs text-[#5E6878]">
              {v.owner?.name} · {v.plateNumber} · {v.color}
            </p>
            <button
              type="button"
              onClick={() => handleDelete(v.id)}
              className="mt-3 rounded-lg bg-[#FEE2E2] px-3 py-1.5 text-xs font-bold text-[#DC2626]"
            >
              {lang === "ar" ? "حذف السيارة" : "Delete Vehicle"}
            </button>
          </div>
        ))}
      </div>
    </AdminLayout>
  );
}

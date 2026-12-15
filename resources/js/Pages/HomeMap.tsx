import { Head } from "@inertiajs/react";
import { MapHomeWorkspace } from "@/components/map/MapHomeWorkspace";

export default function HomeMap() {
  return (
    <>
      <Head title="Along — شارك رحلتك على طريقتك | Carpool your way." />
      <MapHomeWorkspace />
    </>
  );
}

import { memo } from "react";
import AlongMapInner, {
  type AlongMapProps,
  type MapPointItem,
  type RouteArcItem,
} from "./AlongMapInner";

export type { AlongMapProps, MapPointItem, RouteArcItem };

export const AlongMap = memo(function AlongMap(props: AlongMapProps) {
  const { borderless = false, heightClass = "h-96" } = props;
  return (
    <div
      className={`relative w-full overflow-hidden ${
        borderless
          ? "h-full"
          : `rounded-[16px] border border-[#DCE3EE] shadow-[0_2px_8px_rgba(5,4,18,0.06)] ${heightClass}`
      }`}
    >
      <AlongMapInner {...props} />
    </div>
  );
});

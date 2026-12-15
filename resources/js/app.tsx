import React from "react";
import { createRoot } from "react-dom/client";
import { createInertiaApp } from "@inertiajs/react";
import "maplibre-gl/dist/maplibre-gl.css";
import "../css/bootstrap.scss";
import { DirectionProvider } from "@/components/shell/DirectionContext";
import { AppShell } from "@/components/shell/AppShell";
import { ZoomGuard } from "@/components/layout/ZoomGuard";

// Transparently attach Laravel CSRF token & same-origin session cookies to all fetch() calls
if (typeof window !== "undefined" && typeof window.fetch === "function") {
  const originalFetch = window.fetch.bind(window);
  window.fetch = (input: RequestInfo | URL, init?: RequestInit) => {
    const urlStr =
      typeof input === "string"
        ? input
        : input instanceof URL
          ? input.toString()
          : input.url;

    const isSameOrigin =
      urlStr.startsWith("/") || urlStr.startsWith(window.location.origin);

    if (isSameOrigin) {
      const nextInit: RequestInit = {
        ...init,
        credentials: init?.credentials ?? "same-origin",
      };
      const method = (nextInit.method || "GET").toUpperCase();
      const headers = new Headers(nextInit.headers || {});
      headers.set("X-Requested-With", "XMLHttpRequest");
      if (!headers.has("Accept")) {
        headers.set("Accept", "application/json");
      }
      if (!["GET", "HEAD", "OPTIONS"].includes(method)) {
        const xsrfMatch = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
        if (xsrfMatch && !headers.has("X-XSRF-TOKEN")) {
          headers.set("X-XSRF-TOKEN", decodeURIComponent(xsrfMatch[1]));
        } else {
          const token = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content");
          if (token && !headers.has("X-CSRF-TOKEN")) {
            headers.set("X-CSRF-TOKEN", token);
          }
        }
      }
      nextInit.headers = headers;
      return originalFetch(input, nextInit);
    }

    return originalFetch(input, init);
  };
}

createInertiaApp({
  title: (title) => (title ? `${title}` : "Along — شارك رحلتك على طريقتك | Carpool your way."),
  resolve: (name) => {
    const pages = import.meta.glob("./Pages/**/*.tsx", { eager: true }) as Record<
      string,
      { default: React.ComponentType<any> & { layout?: (page: React.ReactNode) => React.ReactNode } }
    >;
    const page = pages[`./Pages/${name}.tsx`];
    if (!page) {
      throw new Error(`Inertia page not found: ./Pages/${name}.tsx`);
    }
    const isAdminPage = name.startsWith("Admin/");
    page.default.layout =
      page.default.layout ??
      ((el: React.ReactNode) => (
        <DirectionProvider>
          <ZoomGuard />
          {isAdminPage ? el : <AppShell>{el}</AppShell>}
        </DirectionProvider>
      ));
    return page;
  },
  setup({ el, App, props }) {
    createRoot(el).render(<App {...props} />);
  },
  progress: {
    color: "#1E90FF",
  },
});

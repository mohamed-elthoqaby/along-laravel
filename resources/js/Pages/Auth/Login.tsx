"use client";

import { Link, router } from "@inertiajs/react";
import { FormEvent, useState } from "react";
import { AlongLogo } from "@/components/ui/AlongLogo";
import { useDirection } from "@/components/shell/DirectionContext";
import { translateApiError } from "@/lib/i18n";

export default function LoginPage() {
  const { lang, t } = useDirection();

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);

  async function handleSubmit(e: FormEvent) {
    e.preventDefault();
    setError("");
    setSubmitting(true);

    try {
      const res = await fetch("/api/auth/login", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ email, password }),
      });

      const data = await res.json();
      if (!res.ok) {
        setError(translateApiError(data.error || "Login failed", lang));
        return;
      }

      window.dispatchEvent(new Event("along:auth-changed"));
      if (data.user.role === "ADMIN") {
        router.visit("/admin");
      } else {
        router.visit("/");
      }
    } catch {
      setError(t.auth.networkErr);
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="mx-auto mt-10 w-full max-w-md">
      <div className="along-card p-6 sm:p-8">
        <div className="mb-6 flex flex-col items-center text-center">
          <AlongLogo size={44} showWordmark showTagline />
          <h1 className="mt-5 text-[22px] font-bold text-[#050412]">
            {t.auth.welcomeBack}
          </h1>
          <p className="mt-1 text-sm text-[#5E6878]">{t.auth.loginSubtitle}</p>
        </div>

        {error && (
          <div role="alert" className="alert alert-danger mb-4 rounded-[12px] bg-[#FEE2E2] p-3 text-sm font-medium text-[#DC2626]">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label
              htmlFor="login-email"
              className="form-label block text-[11px] font-semibold uppercase tracking-wider text-[#5E6878]"
            >
              {t.auth.emailLabel}
            </label>
            <input
              id="login-email"
              type="email"
              dir="ltr"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="you@example.com"
              className="form-control mt-1.5 w-full rounded-[12px] border border-[#DCE3EE] bg-white px-3.5 py-3 text-left text-sm text-[#050412] focus:border-[#1E90FF] focus:outline-none"
            />
          </div>

          <div>
            <label
              htmlFor="login-password"
              className="form-label block text-[11px] font-semibold uppercase tracking-wider text-[#5E6878]"
            >
              {t.auth.passwordLabel}
            </label>
            <input
              id="login-password"
              type="password"
              dir="ltr"
              required
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder={t.auth.passwordPlaceholder}
              className="form-control mt-1.5 w-full rounded-[12px] border border-[#DCE3EE] bg-white px-3.5 py-3 text-left text-sm text-[#050412] focus:border-[#1E90FF] focus:outline-none"
            />
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="along-btn-primary w-full py-3 text-[15px]"
          >
            {submitting ? t.auth.signingIn : t.auth.signInBtn}
          </button>
        </form>

        <p className="mt-5 text-center text-sm text-[#5E6878]">
          {t.auth.newToAlong}{" "}
          <Link
            href="/register"
            className="font-semibold text-[#1E90FF] hover:underline"
          >
            {t.auth.createAccountLink}
          </Link>
        </p>
      </div>
    </div>
  );
}

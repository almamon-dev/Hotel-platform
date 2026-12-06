"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export default function AdminLoginPage() {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (!email.trim() || !password) {
      setError("Work email and password are required.");
      return;
    }

    setLoading(true);
    try {
      const res = await fetch(`${API_URL}/api/v1/auth/login`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ email, password, portal: "admin" }),
      });

      if (!res.ok) {
        const data = await res.json().catch(() => null);
        throw new Error(data?.message ?? "Invalid staff credentials.");
      }

      setSuccess("Authenticated. Opening property console...");
    } catch (err) {
      setError(
        err instanceof Error ? err.message : "Unable to connect to Laravel API.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <main className="admin-auth-page">
      <div className="admin-auth-wrap">
        <Link href="/" className="admin-brand">
          <span className="admin-brand-mark">AO</span>
          <span>
            <span className="admin-brand-title">Aurelia Ops</span>
            <span className="admin-brand-sub">Hotel Admin Console</span>
          </span>
        </Link>

        <section className="admin-card">
          <h1 className="admin-title">Staff Sign In</h1>
          <p className="admin-subtitle">
            Access room inventory, pricing rules, and front-desk reservations.
          </p>

          <form className="admin-form" onSubmit={handleSubmit} noValidate>
            {error && <div className="admin-alert error">{error}</div>}
            {success && <div className="admin-alert success">{success}</div>}

            <div className="admin-field">
              <label className="admin-label" htmlFor="admin-email">
                Work email
              </label>
              <input
                id="admin-email"
                type="email"
                className="admin-input"
                placeholder="manager@hotel.com"
                autoComplete="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>

            <div className="admin-field">
              <div className="admin-label-row">
                <label className="admin-label" htmlFor="admin-password">
                  Password
                </label>
                <Link href="/admin/register" className="admin-link">
                  Need access?
                </Link>
              </div>
              <div className="admin-input-wrap">
                <input
                  id="admin-password"
                  type={showPassword ? "text" : "password"}
                  className="admin-input has-toggle"
                  placeholder="Enter staff password"
                  autoComplete="current-password"
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  required
                />
                <button
                  type="button"
                  className="admin-toggle-btn"
                  onClick={() => setShowPassword((prev) => !prev)}
                >
                  {showPassword ? "Hide" : "Show"}
                </button>
              </div>
            </div>

            <button type="submit" className="admin-submit" disabled={loading}>
              {loading ? "Signing in..." : "Sign in to Console"}
            </button>
          </form>

          <p className="admin-footer">
            Onboarding a new property?{" "}
            <Link href="/admin/register" className="admin-link">
              Register property account
            </Link>
          </p>
        </section>
      </div>
    </main>
  );
}


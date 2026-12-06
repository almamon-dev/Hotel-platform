"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";
import { AuthShell } from "@/components/AuthShell";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export default function GuestLoginPage() {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [remember, setRemember] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (!email.trim() || !password) {
      setError("Please enter both your email address and password.");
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
        body: JSON.stringify({ email, password, remember }),
      });

      if (!res.ok) {
        const data = await res.json().catch(() => null);
        throw new Error(data?.message ?? "Unable to sign in. Please verify your credentials.");
      }

      setSuccess("Welcome back! Redirecting to your reservations...");
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : "Could not reach the authentication service.",
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <AuthShell
      badge="Members & Guests"
      heroTitle="Return to effortless stays, tailored to your itinerary."
      heroDescription="Sign in to manage upcoming reservations, unlock member-exclusive dynamic rates, and enjoy priority check-in across all Aurelia properties."
    >
      <header className="auth-header">
        <h2 className="auth-title">Welcome back</h2>
        <p className="auth-subtitle">
          Sign in with your guest account to continue your booking.
        </p>
      </header>

      <form className="auth-form" onSubmit={handleSubmit} noValidate>
        {error && <div className="auth-alert error">{error}</div>}
        {success && <div className="auth-alert success">{success}</div>}

        <div className="auth-field">
          <label className="auth-label" htmlFor="login-email">
            Email address
          </label>
          <input
            id="login-email"
            type="email"
            className="auth-input"
            placeholder="guest@example.com"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
        </div>

        <div className="auth-field">
          <div className="auth-label-row">
            <label className="auth-label" htmlFor="login-password">
              Password
            </label>
            <Link href="/register" className="auth-link">
              Forgot password?
            </Link>
          </div>
          <div className="auth-input-wrap">
            <input
              id="login-password"
              type={showPassword ? "text" : "password"}
              className="auth-input has-toggle"
              placeholder="Enter your password"
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
            <button
              type="button"
              className="auth-toggle-btn"
              onClick={() => setShowPassword((prev) => !prev)}
            >
              {showPassword ? "Hide" : "Show"}
            </button>
          </div>
        </div>

        <label className="auth-checkbox">
          <input
            type="checkbox"
            checked={remember}
            onChange={(e) => setRemember(e.target.checked)}
          />
          <span>Keep me signed in on this device for 30 days</span>
        </label>

        <button type="submit" className="auth-submit" disabled={loading}>
          {loading ? "Signing in..." : "Sign in to Account"}
        </button>
      </form>

      <div className="auth-divider">or continue with</div>

      <div className="auth-social-row">
        <button type="button" className="auth-social-btn">
          <span>Google</span>
        </button>
        <button type="button" className="auth-social-btn">
          <span>Apple</span>
        </button>
      </div>

      <p className="auth-footer">
        New to Aurelia Stays?{" "}
        <Link href="/register" className="auth-link">
          Create a guest account
        </Link>
      </p>
    </AuthShell>
  );
}


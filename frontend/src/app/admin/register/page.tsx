"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

export default function AdminRegisterPage() {
  const [fullName, setFullName] = useState("");
  const [propertyName, setPropertyName] = useState("");
  const [role, setRole] = useState("property_owner");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (!fullName.trim() || !propertyName.trim() || !email.trim()) {
      setError("Please complete all required property and contact fields.");
      return;
    }

    if (password.length < 8) {
      setError("Password must be at least 8 characters.");
      return;
    }

    if (password !== confirmPassword) {
      setError("Passwords do not match.");
      return;
    }

    setLoading(true);
    try {
      const res = await fetch(`${API_URL}/api/v1/auth/register`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          name: fullName.trim(),
          property_name: propertyName.trim(),
          role,
          email: email.trim(),
          password,
          password_confirmation: confirmPassword,
          portal: "admin",
        }),
      });

      if (!res.ok) {
        const data = await res.json().catch(() => null);
        throw new Error(data?.message ?? "Unable to register property account.");
      }

      setSuccess("Property account registered! You can now sign in.");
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
            <span className="admin-brand-sub">Property Onboarding</span>
          </span>
        </Link>

        <section className="admin-card">
          <h1 className="admin-title">Register Your Property</h1>
          <p className="admin-subtitle">
            Create an admin workspace to manage rooms, rates, and live availability.
          </p>

          <form className="admin-form" onSubmit={handleSubmit} noValidate>
            {error && <div className="admin-alert error">{error}</div>}
            {success && <div className="admin-alert success">{success}</div>}

            <div className="admin-field">
              <label className="admin-label" htmlFor="prop-name">
                Hotel / Property name
              </label>
              <input
                id="prop-name"
                type="text"
                className="admin-input"
                placeholder="Grand Aurelia Cox's Bazar"
                value={propertyName}
                onChange={(e) => setPropertyName(e.target.value)}
                required
              />
            </div>

            <div className="admin-row-2">
              <div className="admin-field">
                <label className="admin-label" htmlFor="staff-name">
                  Your full name
                </label>
                <input
                  id="staff-name"
                  type="text"
                  className="admin-input"
                  placeholder="Mamon Mia"
                  value={fullName}
                  onChange={(e) => setFullName(e.target.value)}
                  required
                />
              </div>

              <div className="admin-field">
                <label className="admin-label" htmlFor="staff-role">
                  Role
                </label>
                <select
                  id="staff-role"
                  className="admin-select"
                  value={role}
                  onChange={(e) => setRole(e.target.value)}
                >
                  <option value="property_owner">Property Owner</option>
                  <option value="general_manager">General Manager</option>
                  <option value="revenue_manager">Revenue Manager</option>
                  <option value="front_desk">Front Desk Lead</option>
                </select>
              </div>
            </div>

            <div className="admin-field">
              <label className="admin-label" htmlFor="staff-email">
                Work email
              </label>
              <input
                id="staff-email"
                type="email"
                className="admin-input"
                placeholder="owner@grandaurelia.com"
                autoComplete="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>

            <div className="admin-field">
              <label className="admin-label" htmlFor="staff-pass">
                Password
              </label>
              <div className="admin-input-wrap">
                <input
                  id="staff-pass"
                  type={showPassword ? "text" : "password"}
                  className="admin-input has-toggle"
                  placeholder="Minimum 8 characters"
                  autoComplete="new-password"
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

            <div className="admin-field">
              <label className="admin-label" htmlFor="staff-confirm">
                Confirm password
              </label>
              <input
                id="staff-confirm"
                type={showPassword ? "text" : "password"}
                className="admin-input"
                placeholder="Re-enter password"
                autoComplete="new-password"
                value={confirmPassword}
                onChange={(e) => setConfirmPassword(e.target.value)}
                required
              />
            </div>

            <button type="submit" className="admin-submit" disabled={loading}>
              {loading ? "Creating workspace..." : "Create Property Account"}
            </button>
          </form>

          <p className="admin-footer">
            Already registered?{" "}
            <Link href="/admin/login" className="admin-link">
              Sign in to Console
            </Link>
          </p>
        </section>
      </div>
    </main>
  );
}


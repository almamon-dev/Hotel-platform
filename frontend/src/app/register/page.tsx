"use client";

import Link from "next/link";
import { useMemo, useState, type FormEvent } from "react";
import { AuthShell } from "@/components/AuthShell";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000";

function getPasswordStrength(value: string): number {
  let score = 0;
  if (value.length >= 8) score += 1;
  if (/[A-Z]/.test(value)) score += 1;
  if (/[0-9]/.test(value)) score += 1;
  if (/[^A-Za-z0-9]/.test(value)) score += 1;
  return score;
}

export default function GuestRegisterPage() {
  const [firstName, setFirstName] = useState("");
  const [lastName, setLastName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [acceptTerms, setAcceptTerms] = useState(false);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const strength = useMemo(() => getPasswordStrength(password), [password]);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);
    setSuccess(null);

    if (!firstName.trim() || !lastName.trim() || !email.trim()) {
      setError("Please fill in your full name and email address.");
      return;
    }

    if (password.length < 8) {
      setError("Password must be at least 8 characters long.");
      return;
    }

    if (password !== confirmPassword) {
      setError("Passwords do not match.");
      return;
    }

    if (!acceptTerms) {
      setError("Please accept the Terms of Service and Privacy Policy to continue.");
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
          name: `${firstName.trim()} ${lastName.trim()}`,
          email: email.trim(),
          phone: phone.trim() || undefined,
          password,
          password_confirmation: confirmPassword,
        }),
      });

      if (!res.ok) {
        const data = await res.json().catch(() => null);
        throw new Error(data?.message ?? "Registration failed. Please check your details.");
      }

      setSuccess("Account created! You can now sign in and start booking.");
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

  const strengthClass =
    strength <= 1 ? "active-weak" : strength <= 2 ? "active-medium" : "active-strong";

  return (
    <AuthShell
      badge="Complimentary Membership"
      heroTitle="Join Aurelia Stays for curated rooms and instant rewards."
      heroDescription="Create your complimentary guest profile to save preferences, earn nights toward suite upgrades, and lock in real-time rates with zero booking fees."
    >
      <header className="auth-header">
        <h2 className="auth-title">Create your account</h2>
        <p className="auth-subtitle">
          Start booking in less than a minute with your guest profile.
        </p>
      </header>

      <form className="auth-form" onSubmit={handleSubmit} noValidate>
        {error && <div className="auth-alert error">{error}</div>}
        {success && <div className="auth-alert success">{success}</div>}

        <div className="auth-row-2">
          <div className="auth-field">
            <label className="auth-label" htmlFor="reg-first">
              First name
            </label>
            <input
              id="reg-first"
              type="text"
              className="auth-input"
              placeholder="Amina"
              autoComplete="given-name"
              value={firstName}
              onChange={(e) => setFirstName(e.target.value)}
              required
            />
          </div>

          <div className="auth-field">
            <label className="auth-label" htmlFor="reg-last">
              Last name
            </label>
            <input
              id="reg-last"
              type="text"
              className="auth-input"
              placeholder="Rahman"
              autoComplete="family-name"
              value={lastName}
              onChange={(e) => setLastName(e.target.value)}
              required
            />
          </div>
        </div>

        <div className="auth-field">
          <label className="auth-label" htmlFor="reg-email">
            Email address
          </label>
          <input
            id="reg-email"
            type="email"
            className="auth-input"
            placeholder="amina@example.com"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
        </div>

        <div className="auth-field">
          <label className="auth-label" htmlFor="reg-phone">
            Phone number (optional)
          </label>
          <input
            id="reg-phone"
            type="tel"
            className="auth-input"
            placeholder="+880 1700-000000"
            autoComplete="tel"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
          />
        </div>

        <div className="auth-field">
          <label className="auth-label" htmlFor="reg-password">
            Password
          </label>
          <div className="auth-input-wrap">
            <input
              id="reg-password"
              type={showPassword ? "text" : "password"}
              className="auth-input has-toggle"
              placeholder="At least 8 characters"
              autoComplete="new-password"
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
          <div className="auth-password-meter" aria-label="Password strength">
            {[1, 2, 3, 4].map((level) => (
              <span
                key={level}
                className={`auth-meter-bar ${strength >= level ? strengthClass : ""}`}
              />
            ))}
          </div>
        </div>

        <div className="auth-field">
          <label className="auth-label" htmlFor="reg-confirm">
            Confirm password
          </label>
          <input
            id="reg-confirm"
            type={showPassword ? "text" : "password"}
            className="auth-input"
            placeholder="Re-enter your password"
            autoComplete="new-password"
            value={confirmPassword}
            onChange={(e) => setConfirmPassword(e.target.value)}
            required
          />
        </div>

        <label className="auth-checkbox">
          <input
            type="checkbox"
            checked={acceptTerms}
            onChange={(e) => setAcceptTerms(e.target.checked)}
          />
          <span>
            I agree to the Aurelia Stays <strong>Terms of Service</strong> and{" "}
            <strong>Privacy Policy</strong>.
          </span>
        </label>

        <button type="submit" className="auth-submit" disabled={loading}>
          {loading ? "Creating account..." : "Create Guest Account"}
        </button>
      </form>

      <p className="auth-footer">
        Already have an account?{" "}
        <Link href="/login" className="auth-link">
          Sign in
        </Link>
      </p>
    </AuthShell>
  );
}


import Link from "next/link";
import type { ReactNode } from "react";

interface AuthShellProps {
  badge: string;
  heroTitle: string;
  heroDescription: string;
  children: ReactNode;
}

export function AuthShell({
  badge,
  heroTitle,
  heroDescription,
  children,
}: AuthShellProps) {
  return (
    <div className="auth-page">
      <aside className="auth-hero">
        <Link href="/" className="auth-brand">
          <span className="auth-brand-mark">A</span>
          <span className="auth-brand-text">
            <span className="auth-brand-name">Aurelia Stays</span>
            <span className="auth-brand-sub">Guest Reservations</span>
          </span>
        </Link>

        <div className="auth-hero-copy">
          <span className="auth-badge">{badge}</span>
          <h1 className="auth-hero-title">{heroTitle}</h1>
          <p className="auth-hero-desc">{heroDescription}</p>

          <div className="auth-perks">
            <div className="auth-perk-card">
              <div className="auth-perk-value">15%</div>
              <div className="auth-perk-label">Member-only seasonal rate savings</div>
            </div>
            <div className="auth-perk-card">
              <div className="auth-perk-value">Instant</div>
              <div className="auth-perk-label">Real-time room lock while you check out</div>
            </div>
            <div className="auth-perk-card">
              <div className="auth-perk-value">24/7</div>
              <div className="auth-perk-label">Direct concierge & flexible changes</div>
            </div>
          </div>
        </div>

        <div className="auth-hero-footer">
          <span>Protected by encrypted sessions</span>
          <span>Aurelia Hospitality Group</span>
        </div>
      </aside>

      <main className="auth-panel">
        <section className="auth-card">{children}</section>
      </main>
    </div>
  );
}


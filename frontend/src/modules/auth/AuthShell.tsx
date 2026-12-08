import Link from "next/link";
import type { ReactNode } from "react";
import { Building2, Gauge, Globe, KeyRound, ShieldCheck, Sparkles } from "lucide-react";

interface AuthShellProps {
  mode: "login" | "register";
  children: ReactNode;
}

const BENEFITS = [
  {
    icon: Building2,
    title: "Dedicated Hotel Workspace",
    desc: "Isolated multi-tenant rooms, rates & guest data per property.",
  },
  {
    icon: KeyRound,
    title: "Front Desk & Housekeeping",
    desc: "Live room status board, instant check-ins & floor tracking.",
  },
  {
    icon: Gauge,
    title: "Rust Dynamic Pricing Engine",
    desc: "Real-time occupancy pricing & atomic Redis booking locks.",
  },
  {
    icon: Sparkles,
    title: "Ready in 60 Seconds",
    desc: "Register your property and launch your HMS dashboard instantly.",
  },
];

export function AuthShell({ mode, children }: AuthShellProps) {
  return (
    <div className="min-h-screen flex flex-col bg-white text-[#111827]">
      {/* Radisson-style crisp hospitality header */}
      <header className="sticky top-0 z-30 h-13 border-b border-[#e5e8ee] bg-white/95 backdrop-blur-sm">
        <div className="mx-auto flex h-full max-w-[1440px] 2xl:max-w-[1600px] items-center justify-between px-4 sm:px-6 lg:px-8">
          <Link href="/" className="flex items-center gap-3.5">
            <span className="flex h-8 w-8 items-center justify-center rounded-[3px] bg-[#0d223c] text-xs font-bold tracking-widest text-white">
              AH
            </span>
            <div className="flex items-center gap-3">
              <span className="text-sm font-semibold uppercase tracking-[0.22em] text-[#0d223c]">
                Aurelia Hotels
              </span>
              <span className="hidden sm:inline-block h-4 w-px bg-[#d5dbe4]" />
              <span className="hidden sm:inline-block text-[11px] font-medium uppercase tracking-[0.18em] text-[#00687f]">
                Cloud HMS
              </span>
            </div>
          </Link>

          <nav className="flex items-center gap-5 text-xs font-medium text-[#4b5563]">
            <span className="hidden md:inline-flex items-center gap-1.5 text-[#5f6b7a]">
              <Globe className="h-3.5 w-3.5" />
              Multi-Tenant SaaS
            </span>
            <Link
              href="/dashboard"
              className="hidden sm:inline-block hover:text-[#0d223c] transition-colors"
            >
              HMS Dashboard
            </Link>
            <Link
              href={mode === "login" ? "/register" : "/login"}
              className="rounded-[3px] border border-[#0d223c] px-3.5 py-1.5 text-xs font-semibold text-[#0d223c] hover:bg-[#0d223c] hover:text-white transition-colors"
            >
              {mode === "login" ? "Register Hotel" : "Hotel Sign In"}
            </Link>
          </nav>
        </div>
      </header>

      {/* Main Two-Column Corporate Hospitality Content */}
      <main className="flex-1 flex items-center bg-[#f7f8fa]">
        <div className="mx-auto grid w-full max-w-[1440px] 2xl:max-w-[1600px] grid-cols-1 lg:grid-cols-[1fr_1.02fr] gap-0 lg:py-6 lg:px-8">
          {/* Left Form Panel */}
          <section className="bg-white px-6 py-6 sm:px-8 sm:py-7 lg:rounded-l-[4px] lg:border lg:border-r-0 lg:border-[#e5e8ee] flex flex-col justify-between">
            <div>
              {/* Mode Switcher Tabs */}
              <div className="mb-5 flex border-b border-[#e5e8ee]">
                <Link
                  href="/login"
                  className={`pb-2.5 pr-6 text-xs font-semibold tracking-wide transition-colors ${
                    mode === "login"
                      ? "border-b-2 border-[#0d223c] text-[#0d223c]"
                      : "text-[#6b7280] hover:text-[#0d223c]"
                  }`}
                >
                  Hotel Sign In
                </Link>
                <Link
                  href="/register"
                  className={`pb-2.5 px-5 text-xs font-semibold tracking-wide transition-colors ${
                    mode === "register"
                      ? "border-b-2 border-[#0d223c] text-[#0d223c]"
                      : "text-[#6b7280] hover:text-[#0d223c]"
                  }`}
                >
                  Register Your Hotel
                </Link>
              </div>

              {children}
            </div>

            <div className="mt-6 flex items-center gap-2 border-t border-[#eef0f4] pt-3.5 text-[11px] text-[#6b7280]">
              <ShieldCheck className="h-3.5 w-3.5 text-[#00687f] shrink-0" />
              <span>
                Tenant-Isolated Data · Powered by Laravel, Rust & PostgreSQL
              </span>
            </div>
          </section>

          {/* Right Architectural Hotel Showcase + HMS Capabilities */}
          <aside className="relative min-h-[340px] lg:min-h-[510px] overflow-hidden bg-[#0d223c] lg:rounded-r-[4px]">
            <img
              src="/images/hotel-lobby.jpg"
              alt="Aurelia Hotels luxury waterfront lobby"
              className="absolute inset-0 h-full w-full object-cover object-center"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-[#081526]/95 via-[#081526]/45 to-[#081526]/15" />

            <div className="relative z-10 flex h-full flex-col justify-end p-6 sm:p-7 text-white">
              <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#7dd3e8]">
                Multi-Tenant Hospitality Cloud
              </p>
              <h2 className="mt-1.5 font-serif text-xl sm:text-2xl font-medium leading-snug text-white">
                One modern HMS platform built for every hotel brand.
              </h2>

              <div className="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                {BENEFITS.map(({ icon: Icon, title, desc }) => (
                  <div
                    key={title}
                    className="rounded-[3px] border border-white/15 bg-white/10 p-2.5 backdrop-blur-md"
                  >
                    <Icon className="h-3.5 w-3.5 text-[#7dd3e8] mb-1.5" />
                    <div className="text-[11px] font-semibold text-white leading-tight">
                      {title}
                    </div>
                    <div className="mt-0.5 text-[10px] leading-snug text-white/75">
                      {desc}
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </aside>
        </div>
      </main>

      {/* Subtle Corporate Footer */}
      <footer className="border-t border-[#e5e8ee] bg-white py-3">
        <div className="mx-auto flex max-w-[1440px] 2xl:max-w-[1600px] flex-wrap items-center justify-between gap-2 px-4 sm:px-6 lg:px-8 text-[11px] text-[#6b7280]">
          <span>© {new Date().getFullYear()} Aurelia Hotel Group. All rights reserved.</span>
          <div className="flex items-center gap-5">
            <span>Privacy Policy</span>
            <span>Terms & Conditions</span>
            <span>Security</span>
          </div>
        </div>
      </footer>
    </div>
  );
}

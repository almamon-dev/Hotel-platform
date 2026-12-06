import Link from "next/link";
import { formatMoney } from "@/lib/pricing";

export default function HomePage() {
  const sampleNightly = formatMoney(18500, "USD");

  return (
    <main style={{ maxWidth: 760, margin: "4rem auto", padding: "0 1.5rem" }}>
      <h1
        style={{
          fontFamily: "var(--font-serif), Georgia, serif",
          fontSize: "2.4rem",
          marginBottom: "0.75rem",
        }}
      >
        Aurelia Stays — Hotel Platform
      </h1>
      <p style={{ color: "var(--text-secondary)", lineHeight: 1.65 }}>
        Next.js frontend connected to the Laravel API (
        <code>{process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000"}</code>) and Rust
        dynamic pricing engine.
      </p>
      <p style={{ marginTop: "1rem" }}>
        Sample Deluxe Room starting rate: <strong>{sampleNightly}</strong> / night
      </p>

      <div style={{ display: "flex", flexWrap: "wrap", gap: "0.85rem", marginTop: "2rem" }}>
        <Link
          href="/login"
          style={{
            padding: "0.75rem 1.4rem",
            borderRadius: "8px",
            background: "#14171c",
            color: "#faf7f0",
            fontWeight: 600,
          }}
        >
          Guest Login
        </Link>
        <Link
          href="/register"
          style={{
            padding: "0.75rem 1.4rem",
            borderRadius: "8px",
            border: "1px solid #d6d0c4",
            background: "#ffffff",
            color: "#14171c",
            fontWeight: 600,
          }}
        >
          Guest Register
        </Link>
        <Link
          href="/admin/login"
          style={{
            padding: "0.75rem 1.4rem",
            borderRadius: "8px",
            background: "#1e293b",
            color: "#38bdf8",
            fontWeight: 600,
          }}
        >
          Admin Login
        </Link>
        <Link
          href="/admin/register"
          style={{
            padding: "0.75rem 1.4rem",
            borderRadius: "8px",
            border: "1px solid #cbd5e1",
            background: "#f8fafc",
            color: "#0f172a",
            fontWeight: 600,
          }}
        >
          Register Property
        </Link>
      </div>
    </main>
  );
}

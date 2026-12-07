"use client";

import Link from "next/link";
import { useState, type FormEvent } from "react";
import { Eye, EyeOff, Loader2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import {
  Card,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8010";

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
    <main className="min-h-screen grid place-items-center p-6 bg-[#0b0f17] bg-[radial-gradient(circle_at_15%_15%,rgba(56,189,248,0.16),transparent_42%),radial-gradient(circle_at_85%_85%,rgba(99,102,241,0.14),transparent_45%)] text-slate-100">
      <div className="w-full max-w-[460px]">
        <Link href="/" className="mb-6 inline-flex items-center gap-3">
          <span className="grid h-10 w-10 place-items-center rounded-lg bg-gradient-to-br from-sky-400 to-blue-600 font-bold text-[#0b0f17]">
            AO
          </span>
          <span className="flex flex-col">
            <span className="font-bold text-base">Aurelia Ops</span>
            <span className="text-[11px] uppercase tracking-[0.14em] text-sky-400">
              Hotel Admin Console
            </span>
          </span>
        </Link>

        <Card className="border-slate-800 bg-[#121826] text-slate-100 shadow-2xl">
          <CardHeader>
            <CardTitle className="font-sans text-2xl text-white">
              Staff Sign In
            </CardTitle>
            <CardDescription className="text-slate-400">
              Access room inventory, pricing rules, and front-desk reservations.
            </CardDescription>
          </CardHeader>

          <CardContent>
            <form className="space-y-4" onSubmit={handleSubmit} noValidate>
              {error && (
                <div className="rounded-[3px] border border-red-500/30 bg-red-500/15 px-3.5 py-2.5 text-xs text-red-300">
                  {error}
                </div>
              )}
              {success && (
                <div className="rounded-[3px] border border-emerald-500/30 bg-emerald-500/15 px-3.5 py-2.5 text-xs text-emerald-300">
                  {success}
                </div>
              )}

              <div className="space-y-1.5">
                <Label htmlFor="admin-email" className="text-slate-300">
                  Work email
                </Label>
                <Input
                  id="admin-email"
                  type="email"
                  placeholder="manager@hotel.com"
                  autoComplete="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  className="bg-[#182133] text-slate-100 placeholder:text-slate-500"
                  required
                />
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <Label htmlFor="admin-password" className="text-slate-300">
                    Password
                  </Label>
                  <Link
                    href="/admin/register"
                    className="text-xs font-semibold text-sky-400 hover:underline"
                  >
                    Need access?
                  </Link>
                </div>
                <div className="relative">
                  <Input
                    id="admin-password"
                    type={showPassword ? "text" : "password"}
                    placeholder="Enter staff password"
                    autoComplete="current-password"
                    value={password}
                    onChange={(e) => setPassword(e.target.value)}
                    className="bg-[#182133] pr-10 text-slate-100 placeholder:text-slate-500"
                    required
                  />
                  <button
                    type="button"
                    aria-label={showPassword ? "Hide password" : "Show password"}
                    onClick={() => setShowPassword((prev) => !prev)}
                    className="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200 cursor-pointer"
                  >
                    {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                  </button>
                </div>
              </div>

              <Button
                type="submit"
                size="lg"
                disabled={loading}
                className="w-full bg-gradient-to-r from-sky-400 to-blue-600 text-[#0b0f17] font-bold hover:opacity-95"
              >
                {loading && <Loader2 className="h-4 w-4 animate-spin" />}
                {loading ? "Signing in..." : "Sign in to Console"}
              </Button>
            </form>
          </CardContent>

          <CardFooter>
            <p className="text-sm text-slate-400">
              Onboarding a new property?{" "}
              <Link
                href="/admin/register"
                className="font-semibold text-sky-400 hover:underline"
              >
                Register property account
              </Link>
            </p>
          </CardFooter>
        </Card>
      </div>
    </main>
  );
}

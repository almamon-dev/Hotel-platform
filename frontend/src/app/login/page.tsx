"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { useEffect, useState, type FormEvent } from "react";
import { Building2, Eye, EyeOff, Loader2 } from "lucide-react";
import { AuthShell } from "@/modules/auth/AuthShell";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Separator } from "@/components/ui/separator";
import { apiRequest, saveAuthSession } from "@/services/auth.service";
import { getCurrentSubdomain, getRootHost, getTenantUrl } from "@/services/tenant.service";
import type { Tenant, User } from "@/types/hotel.types";

export default function HotelLoginPage() {
  const router = useRouter();
  const [rootHost, setRootHost] = useState("localhost:3010");
  const [activeSubdomain, setActiveSubdomain] = useState<string | null>(null);
  const [resolvedTenant, setResolvedTenant] = useState<Tenant | null>(null);

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [remember, setRemember] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    setRootHost(getRootHost());
    const sub = getCurrentSubdomain();
    setActiveSubdomain(sub);

    if (sub) {
      apiRequest<{ tenant: Tenant }>(
        `/api/v1/tenants/resolve?domain=${encodeURIComponent(sub)}`,
      )
        .then((res) => setResolvedTenant(res.tenant))
        .catch(() => {
          // Allow direct email login even if subdomain lookup fails
        });
    }
  }, []);

  async function handleLoginSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);

    if (!email.trim() || !password) {
      setError("Please enter your work email and password.");
      return;
    }

    setLoading(true);
    try {
      const data = await apiRequest<{ token: string; user: User; tenant: Tenant }>(
        "/api/v1/auth/login",
        {
          method: "POST",
          body: JSON.stringify({
            email: email.trim(),
            password,
          }),
        },
      );

      saveAuthSession(data.token, data.user, data.tenant);

      // Automatically redirect to the hotel's own subdomain dashboard
      if (data.tenant?.subdomain && activeSubdomain !== data.tenant.subdomain) {
        window.location.href = getTenantUrl(
          data.tenant.subdomain,
          `/dashboard#token=${encodeURIComponent(data.token)}`,
        );
        return;
      }

      router.push("/dashboard");
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : "Unable to sign in. Please check your credentials.",
      );
      setLoading(false);
    }
  }

  return (
    <AuthShell mode="login">
      <div className="mb-5">
        {resolvedTenant && (
          <div className="mb-3 flex items-center gap-2 rounded-[3px] bg-[#f1f4f8] px-3 py-2">
            <Building2 className="h-4 w-4 text-[#00687f] shrink-0" />
            <div className="min-w-0">
              <div className="truncate text-xs font-semibold text-[#0d223c]">
                {resolvedTenant.name}
              </div>
              <div className="truncate text-[10px] font-mono text-[#5f6b7a]">
                {resolvedTenant.subdomain}.{rootHost}
              </div>
            </div>
          </div>
        )}

        <h1 className="text-xl sm:text-2xl font-semibold tracking-tight text-[#0d223c]">
          Sign in to your Hotel HMS
        </h1>
        <p className="mt-1 text-xs text-[#5f6b7a]">
          Enter your work email & password — we&apos;ll take you straight to your hotel workspace.
        </p>
      </div>

      <form className="space-y-3.5" onSubmit={handleLoginSubmit} noValidate>
        {error && (
          <div className="rounded-[3px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
            {error}
          </div>
        )}

        <div className="flex flex-col gap-2">
          <Label htmlFor="login-email" required>
            Work email address
          </Label>
          <Input
            id="login-email"
            type="email"
            placeholder="owner@yourhotel.com"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
        </div>

        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between">
            <Label htmlFor="login-password" required>
              Password
            </Label>
            <Link
              href="/register"
              className="text-xs font-semibold text-[#00687f] hover:underline"
            >
              Need an account?
            </Link>
          </div>
          <div className="relative">
            <Input
              id="login-password"
              type={showPassword ? "text" : "password"}
              className="pr-10"
              placeholder="Enter your password"
              autoComplete="current-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
            />
            <button
              type="button"
              aria-label={showPassword ? "Hide password" : "Show password"}
              onClick={() => setShowPassword((prev) => !prev)}
              className="absolute right-3 top-1/2 -translate-y-1/2 text-[#6b7280] hover:text-[#0d223c] cursor-pointer"
            >
              {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          </div>
        </div>

        <div className="flex items-center gap-2.5">
          <Checkbox
            id="remember-me"
            checked={remember}
            onCheckedChange={(checked) => setRemember(checked === true)}
            className="data-[state=checked]:border-[#0d223c] data-[state=checked]:bg-[#0d223c]"
          />
          <label
            htmlFor="remember-me"
            className="text-xs text-[#4b5563] cursor-pointer select-none"
          >
            Keep me signed in on this workstation
          </label>
        </div>

        <Button
          type="submit"
          disabled={loading}
          className="w-full h-10 rounded-[3px] bg-[#0d223c] text-white text-xs font-semibold tracking-wide hover:bg-[#163459]"
        >
          {loading && <Loader2 className="h-4 w-4 animate-spin" />}
          {loading ? "Signing in..." : "Sign in to HMS Dashboard"}
        </Button>
      </form>

      <div className="relative my-4 flex items-center">
        <Separator className="flex-1" />
        <span className="px-3 text-[10px] font-medium uppercase tracking-widest text-[#6b7280]">
          Or sign in with
        </span>
        <Separator className="flex-1" />
      </div>

      <div className="grid grid-cols-2 gap-2.5">
        <Button
          type="button"
          variant="outline"
          className="h-9 rounded-[3px] border-[#d8dde6] text-xs text-[#1f2937] hover:bg-[#f7f8fa]"
        >
          Google
        </Button>
        <Button
          type="button"
          variant="outline"
          className="h-9 rounded-[3px] border-[#d8dde6] text-xs text-[#1f2937] hover:bg-[#f7f8fa]"
        >
          Apple
        </Button>
      </div>

      <p className="mt-5 text-center text-xs text-[#5f6b7a]">
        Want to onboard a new hotel?{" "}
        <Link
          href="/register"
          className="font-semibold text-[#00687f] hover:underline"
        >
          Register your hotel domain
        </Link>
      </p>
    </AuthShell>
  );
}

"use client";

import Link from "next/link";
import { useEffect, useMemo, useState, type FormEvent } from "react";
import { CheckCircle2, Eye, EyeOff, Loader2, XCircle } from "lucide-react";
import { AuthShell } from "@/modules/auth/AuthShell";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { apiRequest, saveAuthSession } from "@/services/auth.service";
import { getRootHost, getTenantUrl, slugifySubdomain } from "@/services/tenant.service";
import type { Tenant, User } from "@/types/hotel.types";

function getPasswordStrength(value: string): number {
  let score = 0;
  if (value.length >= 8) score += 1;
  if (/[A-Z]/.test(value)) score += 1;
  if (/[0-9]/.test(value)) score += 1;
  if (/[^A-Za-z0-9]/.test(value)) score += 1;
  return score;
}

export default function HotelRegisterPage() {
  const [hotelName, setHotelName] = useState("");
  const [subdomain, setSubdomain] = useState("");
  const [subdomainTouched, setSubdomainTouched] = useState(false);
  const [domainStatus, setDomainStatus] = useState<
    "idle" | "checking" | "available" | "unavailable"
  >("idle");
  const [domainMessage, setDomainMessage] = useState<string | null>(null);
  const [rootHost, setRootHost] = useState("localhost:3010");

  const [city, setCity] = useState("");
  const [country, setCountry] = useState("Bangladesh");
  const [ownerName, setOwnerName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [acceptTerms, setAcceptTerms] = useState(true);
  const [showPassword, setShowPassword] = useState(false);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const strength = useMemo(() => getPasswordStrength(password), [password]);

  useEffect(() => {
    setRootHost(getRootHost());
  }, []);

  // Auto-suggest subdomain from hotel name until manually edited
  useEffect(() => {
    if (!subdomainTouched) {
      setSubdomain(slugifySubdomain(hotelName));
    }
  }, [hotelName, subdomainTouched]);

  // Live debounced subdomain availability check
  useEffect(() => {
    const clean = slugifySubdomain(subdomain);
    if (!clean) {
      setDomainStatus("idle");
      setDomainMessage(null);
      return;
    }

    if (clean.length < 3) {
      setDomainStatus("unavailable");
      setDomainMessage("Must be at least 3 characters.");
      return;
    }

    setDomainStatus("checking");
    const timer = setTimeout(async () => {
      try {
        const res = await apiRequest<{
          subdomain: string;
          available: boolean;
          reason: string | null;
        }>(`/api/v1/tenants/check-domain?subdomain=${encodeURIComponent(clean)}`);
        setDomainStatus(res.available ? "available" : "unavailable");
        setDomainMessage(res.available ? "Domain is available!" : res.reason);
      } catch {
        setDomainStatus("idle");
        setDomainMessage(null);
      }
    }, 320);

    return () => clearTimeout(timer);
  }, [subdomain]);

  async function handleSubmit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setError(null);

    const cleanSubdomain = slugifySubdomain(subdomain);
    if (!cleanSubdomain || cleanSubdomain.length < 3) {
      setError("Please select a valid hotel workspace domain (at least 3 characters).");
      return;
    }

    if (domainStatus === "unavailable") {
      setError(domainMessage ?? "This hotel domain is not available.");
      return;
    }

    if (!hotelName.trim() || !ownerName.trim() || !email.trim()) {
      setError("Please fill in your hotel name, owner name, and email address.");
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
      setError("Please accept the Terms of Service and Privacy Policy.");
      return;
    }

    setLoading(true);
    try {
      const data = await apiRequest<{ token: string; user: User; tenant: Tenant }>(
        "/api/v1/auth/register",
        {
          method: "POST",
          body: JSON.stringify({
            hotel_name: hotelName.trim(),
            subdomain: cleanSubdomain,
            city: city.trim() || "Dhaka",
            country: country.trim() || "Bangladesh",
            name: ownerName.trim(),
            email: email.trim(),
            phone: phone.trim() || undefined,
            password,
            password_confirmation: confirmPassword,
          }),
        },
      );

      saveAuthSession(data.token, data.user, data.tenant);
      const targetUrl = getTenantUrl(
        data.tenant.subdomain,
        `/dashboard#token=${encodeURIComponent(data.token)}`,
      );
      window.location.href = targetUrl;
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : "Unable to create hotel account. Please try again.",
      );
      setLoading(false);
    }
  }

  const strengthColor =
    strength <= 1 ? "bg-red-500" : strength <= 2 ? "bg-amber-500" : "bg-[#00687f]";

  return (
    <AuthShell mode="register">
      <div className="mb-4">
        <h1 className="text-xl sm:text-2xl font-semibold tracking-tight text-[#0d223c]">
          Register Your Hotel
        </h1>
        <p className="mt-1 text-xs text-[#5f6b7a]">
          Choose your dedicated workspace domain and launch your HMS immediately.
        </p>
      </div>

      <form className="space-y-3.5" onSubmit={handleSubmit} noValidate>
        {error && (
          <div className="rounded-[3px] border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
            {error}
          </div>
        )}

        <div className="flex flex-col gap-2">
          <Label htmlFor="reg-hotel" required>
            Hotel / Property name
          </Label>
          <Input
            id="reg-hotel"
            type="text"
            placeholder="Radisson Blu Dhaka"
            value={hotelName}
            onChange={(e) => setHotelName(e.target.value)}
            required
          />
        </div>

        {/* Dedicated Workspace Domain Picker */}
        <div className="flex flex-col gap-2">
          <div className="flex items-center justify-between">
            <Label htmlFor="reg-subdomain" required>
              Select your hotel domain
            </Label>
            {domainStatus === "checking" && (
              <span className="inline-flex items-center gap-1 text-[11px] text-[#5f6b7a]">
                <Loader2 className="h-3 w-3 animate-spin" />
                Checking...
              </span>
            )}
            {domainStatus === "available" && (
              <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                <CheckCircle2 className="h-3 w-3" />
                Available
              </span>
            )}
            {domainStatus === "unavailable" && (
              <span className="inline-flex items-center gap-1 text-[11px] font-semibold text-red-600">
                <XCircle className="h-3 w-3" />
                {domainMessage ?? "Unavailable"}
              </span>
            )}
          </div>
          <div className="flex items-center rounded-[3px] border border-[#dce0e8] bg-transparent overflow-hidden">
            <Input
              id="reg-subdomain"
              type="text"
              placeholder="radisson-dhaka"
              value={subdomain}
              onChange={(e) => {
                setSubdomainTouched(true);
                setSubdomain(e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, ""));
              }}
              className="rounded-none border-0 bg-transparent font-mono text-xs focus:border-0 focus-visible:border-0"
              required
            />
            <span className="shrink-0 border-l border-[#dce0e8] bg-transparent px-3 py-2.5 text-xs font-medium text-[#4b5563]">
              .{rootHost}
            </span>
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-city">City</Label>
            <Input
              id="reg-city"
              type="text"
              placeholder="Dhaka"
              value={city}
              onChange={(e) => setCity(e.target.value)}
            />
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-country">Country</Label>
            <Input
              id="reg-country"
              type="text"
              placeholder="Bangladesh"
              value={country}
              onChange={(e) => setCountry(e.target.value)}
            />
          </div>
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-owner" required>
              Owner / Manager name
            </Label>
            <Input
              id="reg-owner"
              type="text"
              placeholder="Mamon Mia"
              autoComplete="name"
              value={ownerName}
              onChange={(e) => setOwnerName(e.target.value)}
              required
            />
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-phone">
              Phone <span className="text-[11px] font-normal text-[#6b7280]">(optional)</span>
            </Label>
            <Input
              id="reg-phone"
              type="tel"
              placeholder="+880 1700-000000"
              autoComplete="tel"
              value={phone}
              onChange={(e) => setPhone(e.target.value)}
            />
          </div>
        </div>

        <div className="flex flex-col gap-2">
          <Label htmlFor="reg-email" required>
            Work email address
          </Label>
          <Input
            id="reg-email"
            type="email"
            placeholder="owner@yourhotel.com"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
          />
        </div>

        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-password" required>
              Password
            </Label>
            <div className="relative">
              <Input
                id="reg-password"
                type={showPassword ? "text" : "password"}
                className="pr-9"
                placeholder="Min 8 chars"
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
              />
              <button
                type="button"
                aria-label={showPassword ? "Hide password" : "Show password"}
                onClick={() => setShowPassword((prev) => !prev)}
                className="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#6b7280] hover:text-[#0d223c] cursor-pointer"
              >
                {showPassword ? <EyeOff className="h-3.5 w-3.5" /> : <Eye className="h-3.5 w-3.5" />}
              </button>
            </div>
          </div>

          <div className="flex flex-col gap-2">
            <Label htmlFor="reg-confirm" required>
              Confirm password
            </Label>
            <Input
              id="reg-confirm"
              type={showPassword ? "text" : "password"}
              placeholder="Re-enter password"
              autoComplete="new-password"
              value={confirmPassword}
              onChange={(e) => setConfirmPassword(e.target.value)}
              required
            />
          </div>
        </div>

        <div className="grid grid-cols-4 gap-1.5" aria-label="Password strength">
          {[1, 2, 3, 4].map((level) => (
            <span
              key={level}
              className={`h-1 rounded-full transition-colors ${
                strength >= level ? strengthColor : "bg-[#e5e8ee]"
              }`}
            />
          ))}
        </div>

        <div className="flex items-start gap-2.5 pt-0.5">
          <Checkbox
            id="accept-terms"
            className="mt-0.5 data-[state=checked]:border-[#0d223c] data-[state=checked]:bg-[#0d223c]"
            checked={acceptTerms}
            onCheckedChange={(checked) => setAcceptTerms(checked === true)}
          />
          <label
            htmlFor="accept-terms"
            className="text-[11px] leading-relaxed text-[#4b5563] cursor-pointer select-none"
          >
            I accept the{" "}
            <span className="font-semibold text-[#0d223c]">
              Aurelia HMS Terms & Conditions
            </span>{" "}
            and <span className="font-semibold text-[#0d223c]">Privacy Policy</span>.
          </label>
        </div>

        <Button
          type="submit"
          disabled={loading || domainStatus === "unavailable" || domainStatus === "checking"}
          className="w-full h-10 rounded-[3px] bg-[#0d223c] text-white text-xs font-semibold tracking-wide hover:bg-[#163459]"
        >
          {loading && <Loader2 className="h-4 w-4 animate-spin" />}
          {loading ? "Launching hotel workspace..." : "Create Hotel Workspace"}
        </Button>
      </form>

      <p className="mt-4 text-center text-xs text-[#5f6b7a]">
        Already registered your property?{" "}
        <Link
          href="/login"
          className="font-semibold text-[#00687f] hover:underline"
        >
          Sign in to HMS
        </Link>
      </p>
    </AuthShell>
  );
}

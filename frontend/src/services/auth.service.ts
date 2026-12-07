import type { Tenant, User } from "@/types/hotel.types";

export const API_URL =
  process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8010";

const TOKEN_KEY = "hms_auth_token";
const TENANT_KEY = "hms_tenant";
const USER_KEY = "hms_user";

export function saveAuthSession(token: string, user: User, tenant: Tenant): void {
  if (typeof window === "undefined") return;
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(user));
  localStorage.setItem(TENANT_KEY, JSON.stringify(tenant));
}

export function getAuthToken(): string | null {
  if (typeof window === "undefined") return null;
  return localStorage.getItem(TOKEN_KEY);
}

export function consumeTokenFromHash(): string | null {
  if (typeof window === "undefined") return null;
  const hash = window.location.hash;
  if (!hash || !hash.startsWith("#token=")) return null;
  const token = decodeURIComponent(hash.slice("#token=".length));
  if (token) {
    localStorage.setItem(TOKEN_KEY, token);
    window.history.replaceState(
      null,
      "",
      window.location.pathname + window.location.search,
    );
    return token;
  }
  return null;
}

export function clearAuthSession(): void {
  if (typeof window === "undefined") return;
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
  localStorage.removeItem(TENANT_KEY);
}

export async function apiRequest<T>(
  path: string,
  options: RequestInit = {},
): Promise<T> {
  const token = getAuthToken();
  const headers: Record<string, string> = {
    Accept: "application/json",
    ...(options.body ? { "Content-Type": "application/json" } : {}),
    ...(token ? { Authorization: `Bearer ${token}` } : {}),
    ...((options.headers as Record<string, string> | undefined) ?? {}),
  };

  const res = await fetch(`${API_URL}${path}`, {
    ...options,
    headers,
  });

  const data = await res.json().catch(() => null);

  if (!res.ok) {
    const firstFieldError =
      data?.errors && typeof data.errors === "object"
        ? (Object.values(data.errors).flat()[0] as string | undefined)
        : undefined;
    throw new Error(
      firstFieldError ?? data?.message ?? `Request failed (${res.status})`,
    );
  }

  return data as T;
}


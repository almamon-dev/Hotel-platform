export function slugifySubdomain(input: string): string {
  return input
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9-]+/g, "-")
    .replace(/-+/g, "-")
    .replace(/^-|-$/g, "")
    .slice(0, 50);
}

export function getCurrentSubdomain(): string | null {
  if (typeof window === "undefined") return null;
  const host = window.location.hostname.toLowerCase();

  if (host === "localhost" || host === "127.0.0.1") {
    return null;
  }

  // Local dev: <subdomain>.localhost
  if (host.endsWith(".localhost")) {
    const sub = host.slice(0, -".localhost".length);
    return sub && !sub.includes(".") ? sub : null;
  }

  // Production: <subdomain>.domain.tld (3+ labels)
  const parts = host.split(".");
  if (parts.length >= 3 && parts[0] !== "www") {
    return parts[0];
  }

  return null;
}

export function getRootHost(): string {
  if (typeof window === "undefined") return "localhost:3010";
  const host = window.location.hostname.toLowerCase();
  const port = window.location.port ? `:${window.location.port}` : "";

  if (host === "localhost" || host.endsWith(".localhost")) {
    return `localhost${port}`;
  }

  if (host === "127.0.0.1") {
    return `localhost${port}`;
  }

  const parts = host.split(".");
  const base = parts.length >= 3 ? parts.slice(1).join(".") : host;
  return `${base}${port}`;
}

export function getTenantUrl(subdomain: string, path = "/dashboard"): string {
  if (typeof window === "undefined") return path;
  const protocol = window.location.protocol;
  const rootHost = getRootHost();
  return `${protocol}//${subdomain}.${rootHost}${path}`;
}

export function getRootUrl(path = "/login"): string {
  if (typeof window === "undefined") return path;
  const protocol = window.location.protocol;
  const rootHost = getRootHost();
  return `${protocol}//${rootHost}${path}`;
}


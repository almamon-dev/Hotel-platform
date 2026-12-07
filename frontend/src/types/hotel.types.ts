export interface Tenant {
  id: number;
  name: string;
  slug: string;
  subdomain: string;
  custom_domain: string | null;
  email: string | null;
  phone: string | null;
  city: string | null;
  country: string;
  currency: string;
  plan: string;
  status: string;
}

export interface User {
  id: number;
  tenant_id: number;
  name: string;
  email: string;
  role: string;
  phone: string | null;
}

export interface Room {
  id: number;
  tenant_id: number;
  room_number: string;
  type: string;
  floor: number;
  capacity: number;
  base_rate_cents: number;
  status: "available" | "occupied" | "cleaning" | "maintenance";
}

export interface Booking {
  id: number;
  tenant_id: number;
  room_id: number;
  guest_name: string;
  guest_email: string | null;
  check_in: string;
  check_out: string;
  total_cents: number;
  status: "confirmed" | "checked_in" | "checked_out" | "cancelled";
  room?: {
    id: number;
    room_number: string;
    type: string;
  };
}

export interface DashboardMetrics {
  total_rooms: number;
  available_rooms: number;
  occupied_rooms: number;
  cleaning_rooms: number;
  maintenance_rooms: number;
  occupancy_rate: number;
  active_bookings: number;
  revenue_cents: number;
}

export interface DashboardOverview {
  tenant: Tenant;
  user: User;
  metrics: DashboardMetrics;
  rooms: Room[];
  bookings: Booking[];
}

export interface NightlyRate {
  date: string;
  rate_cents: number;
  is_weekend: boolean;
}

export interface QuoteRequest {
  room_type_id: string;
  check_in: string;
  check_out: string;
  guests: number;
  base_rate_cents: number;
  occupancy_rate?: number;
  currency?: string;
}

export interface QuoteResponse {
  room_type_id: string;
  nights: number;
  currency: string;
  subtotal_cents: number;
  discount_cents: number;
  total_cents: number;
  nightly_breakdown: NightlyRate[];
}

export interface PlatformModule {
  number: number;
  key: string;
  name: string;
  category: string;
  tier: "core" | "pro" | "enterprise";
  default_enabled: boolean;
  icon: string;
  features: string[];
  enabled: boolean;
  enabled_at: string | null;
}

export interface ModulesResponse {
  modules: PlatformModule[];
  summary: {
    total: number;
    enabled: number;
    disabled: number;
  };
}

export interface DashboardRole {
  key: string;
  label: string;
  panel: string;
  scope: "platform" | "tenant";
  description: string;
  default_tab: string;
  tabs: string[];
  modules: "*" | string[];
}

export interface RolesResponse {
  current_role: string;
  roles: DashboardRole[];
}


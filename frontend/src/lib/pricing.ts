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

export function formatMoney(cents: number, currency = "USD"): string {
  return new Intl.NumberFormat("en-US", {
    style: "currency",
    currency,
  }).format(cents / 100);
}


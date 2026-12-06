use std::{net::SocketAddr, sync::Arc};

use axum::{
    extract::State,
    http::StatusCode,
    routing::{get, post},
    Json, Router,
};
use chrono::{Datelike, NaiveDate, Weekday};
use redis::{aio::ConnectionManager, Script};
use serde::{Deserialize, Serialize};
use tower_http::{cors::CorsLayer, trace::TraceLayer};
use tracing_subscriber::{layer::SubscriberExt, util::SubscriberInitExt};
use uuid::Uuid;

#[derive(Clone)]
struct AppState {
    redis: Option<Arc<ConnectionManager>>,
}

#[derive(Serialize)]
struct HealthResponse {
    status: &'static str,
    service: &'static str,
    redis_connected: bool,
}

#[derive(Deserialize)]
struct QuoteRequest {
    room_type_id: String,
    check_in: NaiveDate,
    check_out: NaiveDate,
    guests: u8,
    base_rate_cents: u64,
    #[serde(default = "default_occupancy")]
    occupancy_rate: f64,
    #[serde(default = "default_currency")]
    currency: String,
}

fn default_occupancy() -> f64 {
    0.5
}

fn default_currency() -> String {
    "USD".to_string()
}

#[derive(Serialize)]
struct NightlyRate {
    date: NaiveDate,
    rate_cents: u64,
    is_weekend: bool,
}

#[derive(Serialize)]
struct QuoteResponse {
    room_type_id: String,
    nights: usize,
    currency: String,
    subtotal_cents: u64,
    discount_cents: u64,
    total_cents: u64,
    nightly_breakdown: Vec<NightlyRate>,
}

#[derive(Deserialize)]
struct AcquireLockRequest {
    room_type_id: String,
    check_in: NaiveDate,
    check_out: NaiveDate,
    #[serde(default = "default_ttl_seconds")]
    ttl_seconds: u64,
}

fn default_ttl_seconds() -> u64 {
    900 // 15 minutes
}

#[derive(Serialize)]
struct AcquireLockResponse {
    lock_key: String,
    lock_token: String,
    ttl_seconds: u64,
}

#[derive(Deserialize)]
struct ReleaseLockRequest {
    lock_key: String,
    lock_token: String,
}

#[derive(Serialize)]
struct ReleaseLockResponse {
    released: bool,
}

#[derive(Serialize)]
struct ErrorResponse {
    error: String,
}

#[tokio::main]
async fn main() {
    let _ = dotenvy::dotenv();

    tracing_subscriber::registry()
        .with(
            tracing_subscriber::EnvFilter::try_from_default_env()
                .unwrap_or_else(|_| "pricing_engine=debug,tower_http=debug".into()),
        )
        .with(tracing_subscriber::fmt::layer())
        .init();

    let redis_url =
        std::env::var("REDIS_URL").unwrap_or_else(|_| "redis://127.0.0.1:6379".to_string());

    let redis_conn = match redis::Client::open(redis_url.as_str()) {
        Ok(client) => match ConnectionManager::new(client).await {
            Ok(manager) => {
                tracing::info!("Connected to Redis at {redis_url}");
                Some(Arc::new(manager))
            }
            Err(err) => {
                tracing::warn!("Redis unavailable at startup ({err}); lock endpoints will return 503 until Redis is running");
                None
            }
        },
        Err(err) => {
            tracing::warn!("Invalid REDIS_URL ({err})");
            None
        }
    };

    let state = AppState { redis: redis_conn };

    let app = Router::new()
        .route("/health", get(health))
        .route("/v1/pricing/quote", post(calculate_quote))
        .route("/v1/locks/acquire", post(acquire_lock))
        .route("/v1/locks/release", post(release_lock))
        .layer(CorsLayer::permissive())
        .layer(TraceLayer::new_for_http())
        .with_state(state);

    let port: u16 = std::env::var("PORT")
        .ok()
        .and_then(|p| p.parse().ok())
        .unwrap_or(8081);

    let addr = SocketAddr::from(([0, 0, 0, 0], port));
    tracing::info!("Rust pricing-engine listening on http://{addr}");

    let listener = tokio::net::TcpListener::bind(addr)
        .await
        .expect("failed to bind TCP listener");
    axum::serve(listener, app)
        .await
        .expect("axum server exited with error");
}

async fn health(State(state): State<AppState>) -> Json<HealthResponse> {
    let redis_connected = if let Some(conn) = &state.redis {
        let mut c = (**conn).clone();
        redis::cmd("PING")
            .query_async::<String>(&mut c)
            .await
            .is_ok()
    } else {
        false
    };

    Json(HealthResponse {
        status: "ok",
        service: "pricing-engine",
        redis_connected,
    })
}

async fn calculate_quote(
    Json(req): Json<QuoteRequest>,
) -> Result<Json<QuoteResponse>, (StatusCode, Json<ErrorResponse>)> {
    if req.check_out <= req.check_in {
        return Err((
            StatusCode::BAD_REQUEST,
            Json(ErrorResponse {
                error: "check_out must be after check_in".to_string(),
            }),
        ));
    }

    let occupancy = req.occupancy_rate.clamp(0.0, 1.0);
    // Demand multiplier scales smoothly from 0.95x (low demand) to 1.35x (high demand)
    let demand_multiplier = 0.95 + (occupancy * 0.40);
    let extra_guest_cents: u64 = if req.guests > 2 {
        u64::from(req.guests - 2) * 2_500
    } else {
        0
    };

    let mut nightly_breakdown = Vec::new();
    let mut current = req.check_in;
    let mut subtotal_cents: u64 = 0;

    while current < req.check_out {
        let is_weekend = matches!(current.weekday(), Weekday::Fri | Weekday::Sat);
        let weekend_multiplier = if is_weekend { 1.15 } else { 1.0 };

        let computed =
            ((req.base_rate_cents as f64) * demand_multiplier * weekend_multiplier).round() as u64
                + extra_guest_cents;

        subtotal_cents += computed;
        nightly_breakdown.push(NightlyRate {
            date: current,
            rate_cents: computed,
            is_weekend,
        });

        current = current.succ_opt().ok_or_else(|| {
            (
                StatusCode::BAD_REQUEST,
                Json(ErrorResponse {
                    error: "invalid date range".to_string(),
                }),
            )
        })?;
    }

    let nights = nightly_breakdown.len();
    // 10% length-of-stay discount for 5+ nights, 5% for 3-4 nights
    let discount_rate = if nights >= 5 {
        0.10
    } else if nights >= 3 {
        0.05
    } else {
        0.0
    };
    let discount_cents = ((subtotal_cents as f64) * discount_rate).round() as u64;
    let total_cents = subtotal_cents.saturating_sub(discount_cents);

    Ok(Json(QuoteResponse {
        room_type_id: req.room_type_id,
        nights,
        currency: req.currency,
        subtotal_cents,
        discount_cents,
        total_cents,
        nightly_breakdown,
    }))
}

async fn acquire_lock(
    State(state): State<AppState>,
    Json(req): Json<AcquireLockRequest>,
) -> Result<Json<AcquireLockResponse>, (StatusCode, Json<ErrorResponse>)> {
    let Some(conn) = &state.redis else {
        return Err((
            StatusCode::SERVICE_UNAVAILABLE,
            Json(ErrorResponse {
                error: "Redis is not connected".to_string(),
            }),
        ));
    };

    if req.check_out <= req.check_in {
        return Err((
            StatusCode::BAD_REQUEST,
            Json(ErrorResponse {
                error: "check_out must be after check_in".to_string(),
            }),
        ));
    }

    let lock_key = format!(
        "booking:lock:{}:{}:{}",
        req.room_type_id, req.check_in, req.check_out
    );
    let lock_token = Uuid::new_v4().to_string();
    let mut c = (**conn).clone();

    let acquired: Option<String> = redis::cmd("SET")
        .arg(&lock_key)
        .arg(&lock_token)
        .arg("NX")
        .arg("EX")
        .arg(req.ttl_seconds)
        .query_async(&mut c)
        .await
        .map_err(|err| {
            (
                StatusCode::INTERNAL_SERVER_ERROR,
                Json(ErrorResponse {
                    error: format!("Redis error: {err}"),
                }),
            )
        })?;

    if acquired.is_none() {
        return Err((
            StatusCode::CONFLICT,
            Json(ErrorResponse {
                error: "Room inventory is currently locked for these dates".to_string(),
            }),
        ));
    }

    Ok(Json(AcquireLockResponse {
        lock_key,
        lock_token,
        ttl_seconds: req.ttl_seconds,
    }))
}

async fn release_lock(
    State(state): State<AppState>,
    Json(req): Json<ReleaseLockRequest>,
) -> Result<Json<ReleaseLockResponse>, (StatusCode, Json<ErrorResponse>)> {
    let Some(conn) = &state.redis else {
        return Err((
            StatusCode::SERVICE_UNAVAILABLE,
            Json(ErrorResponse {
                error: "Redis is not connected".to_string(),
            }),
        ));
    };

    let mut c = (**conn).clone();
    // Atomic compare-and-delete so a caller can only release its own lock
    let script = Script::new(
        r#"
        if redis.call("get", KEYS[1]) == ARGV[1] then
            return redis.call("del", KEYS[1])
        else
            return 0
        end
        "#,
    );

    let deleted: i32 = script
        .key(&req.lock_key)
        .arg(&req.lock_token)
        .invoke_async(&mut c)
        .await
        .map_err(|err| {
            (
                StatusCode::INTERNAL_SERVER_ERROR,
                Json(ErrorResponse {
                    error: format!("Redis error: {err}"),
                }),
            )
        })?;

    Ok(Json(ReleaseLockResponse {
        released: deleted > 0,
    }))
}

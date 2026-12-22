export type ProfileStatus = "fresh" | "stale" | "failing";

export type RefreshOutcome =
    | "success"
    | "duplicate"
    | "stale"
    | "rate_limited"
    | "server_error"
    | "timeout"
    | "malformed"
    | "permanent"
    | "cooldown_skipped"
    | "corrupted";

export type WorkloadMode = "legacy" | "fixed";

export interface ProfileListItem {
    id: number;
    username: string;
    display_name: string | null;
    likes: number | null;
    revision: number | null;
    status: ProfileStatus;
    last_succeeded_at: string | null;
    next_refresh_due_at: string | null;
}

export interface ProfileDetail extends ProfileListItem {
    last_attempted_at: string | null;
    last_failed_at: string | null;
    last_failure_code: string | null;
    consecutive_failures: number;
    details: ProfileDetails;
}

export interface ProfileDetails {
    id?: number;
    about?: string;
    avatar_url?: string;
    header_url?: string;
    posts_count?: number;
    photos_count?: number;
    videos_count?: number;
    subscribers_count?: number;
    subscribe_price?: number;
    is_verified?: boolean;
    joined_at?: string;
    website?: string;
    location?: string;
}

export interface Attempt {
    id: number;
    outcome: RefreshOutcome;
    http_status: number | null;
    revision_seen: number | null;
    duration_ms: number;
    created_at: string;
}

export interface WorkloadRun {
    id: number;
    mode: WorkloadMode;
    seed: number;
    busy_jobs: number;
    calm_profiles: number;
    started_at: string;
    finished_at: string | null;
    true_successes: number;
    completed_jobs: number;
}

export interface WorkloadCounters {
    run_id: number;
    mode: WorkloadMode;
    pending: number;
    true_successes: number;
    completed_jobs: number;
    oldest_pending_age_ms: number | null;
}

export interface WorkloadDefaults {
    mode: WorkloadMode;
    seed: number;
    busy_jobs: number;
    calm_profiles: number;
    rate_limit_seconds: number;
    latency_min_ms: number;
    latency_max_ms: number;
}

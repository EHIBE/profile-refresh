import { Link } from "@inertiajs/react";
import type { ReactNode } from "react";

const tabs = [
    { href: "/profiles", label: "Profiles", hint: "what each profile holds" },
    { href: "/workload", label: "Workload", hint: "legacy vs fixed, measured" },
];

export function LedgerShell({
    title,
    intro,
    active,
    children,
}: {
    title: string;
    intro: ReactNode;
    active: string;
    children: ReactNode;
}) {
    return (
        <div className="mx-auto max-w-6xl px-4 pb-16 sm:px-8">
            <header className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2 border-b-2 border-ink py-4">
                <Link
                    href="/profiles"
                    className="text-lg font-semibold tracking-tight no-underline"
                >
                    FansAPI
                    <span className="ml-2 text-sm font-normal text-ink-soft">
                        profile refresh ledger
                    </span>
                </Link>
                <nav aria-label="Sections" className="flex gap-5 text-sm">
                    {tabs.map((tab) => (
                        <Link
                            key={tab.href}
                            href={tab.href}
                            aria-current={
                                tab.href === active ? "page" : undefined
                            }
                            className="py-1 text-ink-soft hover:text-ink aria-[current=page]:border-b-2 aria-[current=page]:border-ledger aria-[current=page]:text-ink"
                        >
                            {tab.label}
                            <span className="ml-1.5 hidden text-xs text-ink-soft lg:inline">
                                {tab.hint}
                            </span>
                        </Link>
                    ))}
                </nav>
            </header>
            <main>
                <h1 className="mt-10 mb-3 text-2xl font-semibold tracking-tight text-balance">
                    {title}
                </h1>
                <p className="mb-8 max-w-3xl leading-relaxed text-pretty text-ink-soft">
                    {intro}
                </p>
                {children}
            </main>
        </div>
    );
}

export function Sheet({
    caption,
    children,
}: {
    caption: string;
    children: ReactNode;
}) {
    return (
        <div className="overflow-x-auto border border-rule-strong bg-sheet">
            <table className="w-full border-collapse text-sm">
                <caption className="sr-only">{caption}</caption>
                {children}
            </table>
        </div>
    );
}

export const th =
    "border-b-2 border-rule-strong px-3 py-2 text-left text-xs font-semibold text-ink-soft";
export const thNum = `${th} text-right`;
export const td = "border-b border-rule px-3 py-2 align-top";
export const tdNum = `${td} text-right whitespace-nowrap`;

export function Figure({ value }: { value: number | null }) {
    return value === null ? (
        <span className="text-ink-soft">none</span>
    ) : (
        <>{value.toLocaleString("en-US")}</>
    );
}

export function Moment({
    value,
    empty = "never",
}: {
    value: string | null;
    empty?: string;
}) {
    if (value === null) {
        return <span className="text-ink-soft">{empty}</span>;
    }

    return (
        <time dateTime={value} className="whitespace-nowrap">
            {value.replace("T", " ").replace("Z", " UTC")}
        </time>
    );
}

const stamp =
    "inline-block border px-1.5 py-px text-xs font-semibold leading-5";

export function StatusStamp({ status }: { status: string }) {
    const tone =
        status === "failing"
            ? "border-debit bg-debit-wash text-debit"
            : status === "stale"
              ? "border-ink-soft text-ink-soft"
              : "border-ledger text-ledger";

    return <span className={`${stamp} ${tone}`}>{status}</span>;
}

const applied = new Set(["success", "duplicate", "stale"]);
const skipped = new Set(["cooldown_skipped"]);

export function OutcomeStamp({ outcome }: { outcome: string }) {
    const tone = applied.has(outcome)
        ? "border-ledger text-ledger"
        : skipped.has(outcome)
          ? "border-ink-soft text-ink-soft"
          : "border-debit bg-debit-wash text-debit";

    return (
        <span className={`${stamp} ${tone}`}>{outcome.replace("_", " ")}</span>
    );
}

export const statusMeaning: Record<string, string> = {
    fresh: "Last refresh succeeded and the next one is not due yet.",
    stale: "Never refreshed, or the next refresh is overdue.",
    failing: "The latest attempts failed. Stored likes are kept, not zeroed.",
};

export const outcomeMeaning: Record<string, string> = {
    success: "Newer revision stored.",
    duplicate: "Same revision as stored. Nothing to change.",
    stale: "Older revision. The revision guard refused to write it.",
    rate_limited:
        "Upstream said 429. The account cools down, the job retries later.",
    server_error: "Upstream 5xx. Retried with backoff.",
    timeout: "Upstream too slow. Retried with backoff.",
    malformed: "Payload unreadable. Failed at once and alerted, no retry.",
    permanent: "Upstream says the profile is gone. No retry.",
    cooldown_skipped: "Account cooling down. Upstream not called.",
    corrupted: "Legacy handler wrote a wrong value. The incident.",
};

export function Legend({
    title,
    items,
}: {
    title: string;
    items: [ReactNode, string][];
}) {
    return (
        <section aria-label={title} className="mb-8">
            <h2 className="mb-2 text-xs font-semibold text-ink-soft">
                {title}
            </h2>
            <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                {items.map(([term, meaning], index) => (
                    <div key={index} className="flex items-baseline gap-2">
                        <dt className="shrink-0">{term}</dt>
                        <dd className="text-ink-soft">{meaning}</dd>
                    </div>
                ))}
            </dl>
        </section>
    );
}

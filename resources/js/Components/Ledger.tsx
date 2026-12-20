import { Link } from "@inertiajs/react";
import type { ReactNode } from "react";
import { Icon, type IconName } from "./Icons";

const tabs: { href: string; label: string; icon: IconName }[] = [
    { href: "/profiles", label: "Profiles", icon: "users" },
    { href: "/workload", label: "Workload", icon: "gauge" },
];

export function LedgerShell({
    title,
    subtitle,
    active,
    aside,
    children,
}: {
    title: ReactNode;
    subtitle?: ReactNode;
    active: string;
    aside?: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="min-h-screen">
            <header className="sticky top-0 z-10 bg-ink text-sheet">
                <div className="mx-auto flex h-14 max-w-[1600px] items-center gap-8 px-4 sm:px-6 lg:px-10">
                    <Link
                        href="/profiles"
                        prefetch
                        className="flex items-center gap-2 font-semibold"
                    >
                        <span className="grid size-8 place-items-center rounded-lg bg-ledger">
                            <Icon name="logo" className="size-[18px]" />
                        </span>
                        <span className="hidden sm:inline">FansAPI</span>
                    </Link>
                    <nav aria-label="Sections" className="flex h-full gap-1">
                        {tabs.map((tab) => (
                            <Link
                                key={tab.href}
                                href={tab.href}
                                prefetch
                                aria-current={
                                    tab.href === active ? "page" : undefined
                                }
                                className="flex items-center gap-2 border-b-2 border-transparent px-3 text-sm text-sheet/70 transition-colors duration-150 hover:text-sheet aria-[current=page]:border-ledger-wash aria-[current=page]:text-sheet"
                            >
                                <Icon name={tab.icon} />
                                {tab.label}
                            </Link>
                        ))}
                    </nav>
                </div>
            </header>
            <main className="mx-auto max-w-[1600px] px-4 pt-8 pb-16 sm:px-6 lg:px-10">
                <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
                    <div className="min-w-0">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {title}
                        </h1>
                        {subtitle && (
                            <p className="mt-1 text-sm text-ink-soft">
                                {subtitle}
                            </p>
                        )}
                    </div>
                    {aside}
                </div>
                {children}
            </main>
        </div>
    );
}

export function Card({
    title,
    icon,
    action,
    children,
    className = "",
}: {
    title?: ReactNode;
    icon?: IconName;
    action?: ReactNode;
    children: ReactNode;
    className?: string;
}) {
    return (
        <section className={`card overflow-hidden ${className}`}>
            {title && (
                <div className="flex items-center justify-between gap-3 border-b border-rule px-5 py-3.5">
                    <h2 className="flex items-center gap-2 font-semibold">
                        {icon && (
                            <Icon
                                name={icon}
                                className="size-[18px] text-ledger"
                            />
                        )}
                        {title}
                    </h2>
                    {action}
                </div>
            )}
            {children}
        </section>
    );
}

export function Table({
    caption,
    children,
}: {
    caption: string;
    children: ReactNode;
}) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full border-collapse text-sm">
                <caption className="sr-only">{caption}</caption>
                {children}
            </table>
        </div>
    );
}

export const th =
    "bg-canvas/60 px-5 py-2.5 text-left text-xs font-semibold text-ink-soft whitespace-nowrap";
export const thNum = `${th} text-right`;
export const td = "border-t border-rule px-5 py-3 align-middle";
export const tdNum = `${td} text-right whitespace-nowrap`;

export function Figure({ value }: { value: number | null }) {
    return value === null ? (
        <span className="text-ink-soft">—</span>
    ) : (
        <>{value.toLocaleString("en-US")}</>
    );
}

const moment = new Intl.DateTimeFormat("en-GB", {
    day: "numeric",
    month: "short",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "UTC",
});

export function Moment({
    value,
    empty = "Never",
}: {
    value: string | null;
    empty?: string;
}) {
    if (value === null) {
        return <span className="text-ink-soft">{empty}</span>;
    }

    return (
        <time dateTime={value} title={value} className="whitespace-nowrap">
            {moment.format(new Date(value))}
        </time>
    );
}

type Tone = "good" | "warn" | "bad" | "mute";

const tones: Record<Tone, string> = {
    good: "bg-ledger-wash text-ledger",
    warn: "bg-warn-wash text-warn",
    bad: "bg-debit-wash text-debit",
    mute: "bg-mute-wash text-ink-soft",
};

export function Badge({
    tone,
    icon,
    label,
    hint,
}: {
    tone: Tone;
    icon: IconName;
    label: string;
    hint?: string;
}) {
    return (
        <span
            title={hint}
            className={`inline-flex items-center gap-1.5 rounded-full py-0.5 pr-2.5 pl-1.5 text-xs font-semibold whitespace-nowrap ${tones[tone]}`}
        >
            <Icon name={icon} className="size-3.5" />
            {label}
        </span>
    );
}

const statuses: Record<string, [Tone, IconName, string, string]> = {
    fresh: ["good", "check", "Fresh", "Refreshed, next refresh not due yet"],
    stale: ["mute", "clock", "Stale", "Never refreshed or overdue"],
    failing: [
        "bad",
        "alert",
        "Failing",
        "Latest attempts failed, stored likes kept",
    ],
};

export function StatusBadge({ status }: { status: string }) {
    const [tone, icon, label, hint] = statuses[status] ?? [
        "mute",
        "clock",
        status,
        "",
    ];

    return <Badge tone={tone} icon={icon} label={label} hint={hint} />;
}

export const outcomes: Record<string, [Tone, IconName, string, string]> = {
    success: ["good", "check", "Success", "Newer revision stored"],
    duplicate: [
        "mute",
        "equal",
        "Duplicate",
        "Same revision, nothing to change",
    ],
    stale: ["mute", "shield", "Stale", "Older revision refused by the guard"],
    rate_limited: [
        "warn",
        "retry",
        "Rate limited",
        "429, account cools down, retried",
    ],
    server_error: [
        "warn",
        "retry",
        "Server error",
        "5xx, retried with backoff",
    ],
    timeout: ["warn", "retry", "Timeout", "Too slow, retried with backoff"],
    malformed: [
        "bad",
        "x",
        "Malformed",
        "Unreadable payload, alerted, no retry",
    ],
    permanent: ["bad", "x", "Permanent", "Profile gone upstream, no retry"],
    cooldown_skipped: [
        "mute",
        "pause",
        "Cooldown skipped",
        "Account cooling down, upstream not called",
    ],
    corrupted: ["bad", "alert", "Corrupted", "Legacy wrote a wrong value"],
};

export function OutcomeBadge({ outcome }: { outcome: string }) {
    const [tone, icon, label, hint] = outcomes[outcome] ?? [
        "mute",
        "clock",
        outcome,
        "",
    ];

    return <Badge tone={tone} icon={icon} label={label} hint={hint} />;
}

export function Empty({
    icon,
    title,
    children,
}: {
    icon: IconName;
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-2 px-6 py-14 text-center">
            <span className="grid size-11 place-items-center rounded-full bg-mute-wash text-ink-soft">
                <Icon name={icon} className="size-5" />
            </span>
            <p className="font-semibold">{title}</p>
            {children && (
                <p className="max-w-sm text-sm text-ink-soft">{children}</p>
            )}
        </div>
    );
}

export function Avatar({ name }: { name: string }) {
    return (
        <span
            aria-hidden="true"
            className="grid size-8 shrink-0 place-items-center rounded-full bg-ledger-wash text-xs font-semibold text-ledger uppercase"
        >
            {name.slice(0, 2)}
        </span>
    );
}

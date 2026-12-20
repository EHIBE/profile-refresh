import type { ReactNode } from "react";

export type IconName =
    | "logo"
    | "users"
    | "gauge"
    | "check"
    | "clock"
    | "alert"
    | "x"
    | "pause"
    | "equal"
    | "shield"
    | "retry"
    | "search"
    | "play"
    | "back"
    | "chevron"
    | "inbox"
    | "bolt"
    | "history";

const paths: Record<IconName, ReactNode> = {
    logo: (
        <>
            <path d="M20 12a8 8 0 0 1-13.7 5.6" />
            <path d="M4 12a8 8 0 0 1 13.7-5.6" />
            <path d="M18 3v4h-4M6 21v-4h4" />
        </>
    ),
    users: (
        <>
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20a6.5 6.5 0 0 1 13 0" />
            <path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5" />
        </>
    ),
    gauge: (
        <>
            <path d="M3.5 17a9 9 0 1 1 17 0" />
            <path d="m12 13 4-5" />
            <circle cx="12" cy="13" r="1.5" />
        </>
    ),
    check: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="m8 12.5 2.8 2.8L16.5 9.5" />
        </>
    ),
    clock: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M12 7v5l3 2" />
        </>
    ),
    alert: (
        <>
            <path d="M12 3.5 2.5 20h19L12 3.5Z" />
            <path d="M12 10v4.5M12 17.5v.01" />
        </>
    ),
    x: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="m9 9 6 6M15 9l-6 6" />
        </>
    ),
    pause: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M10 9v6M14 9v6" />
        </>
    ),
    equal: (
        <>
            <circle cx="12" cy="12" r="9" />
            <path d="M8.5 10h7M8.5 14h7" />
        </>
    ),
    shield: (
        <>
            <path d="M12 3 4.5 6v5.5c0 4.5 3.2 8 7.5 9.5 4.3-1.5 7.5-5 7.5-9.5V6L12 3Z" />
            <path d="m9 12 2.2 2.2L15 10.5" />
        </>
    ),
    retry: (
        <>
            <path d="M4 12a8 8 0 0 1 14-5.3L20 9" />
            <path d="M20 4v5h-5" />
            <path d="M20 12a8 8 0 0 1-14 5.3L4 15" />
        </>
    ),
    search: (
        <>
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.5-3.5" />
        </>
    ),
    play: <path d="M7 4.5v15l12-7.5-12-7.5Z" />,
    back: <path d="M15 5l-7 7 7 7" />,
    chevron: <path d="m9 5 7 7-7 7" />,
    inbox: (
        <>
            <path d="M3 13.5 5.5 5h13l2.5 8.5V19H3v-5.5Z" />
            <path d="M3 13.5h5l1.5 2.5h5l1.5-2.5h5" />
        </>
    ),
    bolt: <path d="M13 2.5 4.5 13.5H11l-1 8 8.5-11H12l1-8Z" />,
    history: (
        <>
            <path d="M3.5 12a8.5 8.5 0 1 0 2.5-6" />
            <path d="M3 4v4h4" />
            <path d="M12 7.5V12l3 2" />
        </>
    ),
};

export function Icon({
    name,
    className = "size-4",
}: {
    name: IconName;
    className?: string;
}) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth={1.8}
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className={`shrink-0 ${className}`}
        >
            {paths[name]}
        </svg>
    );
}

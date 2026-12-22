import { Head, Link } from "@inertiajs/react";
import type { ReactNode } from "react";
import { Icon } from "../../Components/Icons";
import {
    Avatar,
    Card,
    Empty,
    Figure,
    LedgerShell,
    Moment,
    OutcomeBadge,
    StatusBadge,
    Table,
    outcomes,
    td,
    tdNum,
    th,
    thNum,
} from "../../Components/Ledger";
import type {
    Attempt,
    ProfileDetail,
    ProfileDetails,
} from "../../types/fansapi";

interface Props {
    profile: ProfileDetail;
    attempts: Attempt[];
}

function sentence(code: string): string {
    const words = code.replaceAll("_", " ");

    return words.charAt(0).toUpperCase() + words.slice(1);
}

function Stat({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="card px-5 py-4">
            <div className="text-xs font-semibold text-ink-soft">{label}</div>
            <div className="mt-1 text-xl font-semibold">{children}</div>
        </div>
    );
}

function detailRows(details: ProfileDetails): [string, ReactNode][] {
    const count = (value?: number) => value?.toLocaleString("en-US");
    const link = (url?: string) =>
        url && (
            <a href={url} rel="noreferrer" className="break-all underline">
                {url}
            </a>
        );
    const rows: [string, ReactNode][] = [
        ["About", details.about],
        ["OnlyFans ID", details.id],
        [
            "Verified",
            details.is_verified === undefined
                ? undefined
                : details.is_verified
                  ? "Yes"
                  : "No",
        ],
        ["Joined", details.joined_at?.slice(0, 10)],
        ["Posts", count(details.posts_count)],
        ["Photos", count(details.photos_count)],
        ["Videos", count(details.videos_count)],
        ["Subscribers", count(details.subscribers_count)],
        [
            "Price",
            details.subscribe_price === undefined
                ? undefined
                : details.subscribe_price === 0
                  ? "Free"
                  : `$${details.subscribe_price}`,
        ],
        ["Location", details.location],
        ["Website", details.website],
        ["Avatar", link(details.avatar_url)],
        ["Header", link(details.header_url)],
    ];

    return rows.filter(([, value]) => value !== undefined && value !== "");
}

export default function Show({ profile, attempts }: Props) {
    const details = detailRows(profile.details);

    return (
        <LedgerShell
            title={
                <span className="flex flex-wrap items-center gap-3">
                    <Avatar name={profile.username} />
                    {profile.username}
                    <StatusBadge status={profile.status} />
                </span>
            }
            subtitle={
                profile.display_name !== profile.username
                    ? profile.display_name
                    : null
            }
            active="/profiles"
            aside={
                <Link
                    href="/profiles"
                    prefetch
                    className="inline-flex items-center gap-1.5 rounded-lg border border-rule bg-sheet px-3 py-1.5 text-sm font-medium no-underline transition-colors duration-150 hover:border-rule-strong"
                >
                    <Icon name="back" /> All profiles
                </Link>
            }
        >
            <Head title={profile.username} />

            <div className="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
                <Stat label="Likes">
                    <Figure value={profile.likes} />
                </Stat>
                <Stat label="Revision">
                    <Figure value={profile.revision} />
                </Stat>
                <Stat label="Last success">
                    <Moment value={profile.last_succeeded_at} />
                </Stat>
                <Stat label="Next refresh">
                    <Moment
                        value={profile.next_refresh_due_at}
                        empty="Not scheduled"
                    />
                </Stat>
            </div>

            <dl className="mb-6 flex flex-wrap gap-x-8 gap-y-2 text-sm">
                <div className="flex gap-2">
                    <dt className="text-ink-soft">Failures in a row</dt>
                    <dd
                        className={
                            profile.consecutive_failures > 0
                                ? "font-semibold text-debit"
                                : "font-semibold"
                        }
                    >
                        {profile.consecutive_failures}
                    </dd>
                </div>
                <div className="flex gap-2">
                    <dt className="text-ink-soft">Last failure</dt>
                    <dd className="font-semibold">
                        {profile.last_failure_code
                            ? sentence(profile.last_failure_code)
                            : "None"}
                        {profile.last_failed_at && (
                            <span className="ml-1 font-normal text-ink-soft">
                                · <Moment value={profile.last_failed_at} />
                            </span>
                        )}
                    </dd>
                </div>
                <div className="flex gap-2">
                    <dt className="text-ink-soft">Last attempt</dt>
                    <dd className="font-semibold">
                        <Moment value={profile.last_attempted_at} />
                    </dd>
                </div>
            </dl>

            <div className="card mb-6 px-5 py-4">
                <h2 className="mb-3 font-semibold">Profile</h2>
                {details.length === 0 ? (
                    <p className="text-sm text-ink-soft">
                        Filled by the first successful refresh.
                    </p>
                ) : (
                    <dl className="grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                        {details.map(([label, value]) => (
                            <div key={label}>
                                <dt className="text-ink-soft">{label}</dt>
                                <dd className="font-semibold whitespace-pre-line">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>

            <Card
                title="Attempts"
                icon="history"
                action={
                    <span className="text-xs text-ink-soft">
                        Newest first · last 50
                    </span>
                }
            >
                {attempts.length === 0 ? (
                    <Empty icon="inbox" title="No attempts yet">
                        Rows appear here as refresh jobs run.
                    </Empty>
                ) : (
                    <Table caption="Last 50 refresh attempts, newest first">
                        <thead>
                            <tr>
                                <th scope="col" className={th}>
                                    When
                                </th>
                                <th scope="col" className={th}>
                                    Outcome
                                </th>
                                <th
                                    scope="col"
                                    className={`${th} hidden md:table-cell`}
                                >
                                    Meaning
                                </th>
                                <th scope="col" className={thNum}>
                                    HTTP
                                </th>
                                <th
                                    scope="col"
                                    className={`${thNum} hidden sm:table-cell`}
                                >
                                    Revision
                                </th>
                                <th scope="col" className={thNum}>
                                    Time
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {attempts.map((attempt) => (
                                <tr key={attempt.id}>
                                    <td className={td}>
                                        <Moment value={attempt.created_at} />
                                    </td>
                                    <td className={td}>
                                        <OutcomeBadge
                                            outcome={attempt.outcome}
                                        />
                                    </td>
                                    <td
                                        className={`${td} hidden text-ink-soft md:table-cell`}
                                    >
                                        {outcomes[attempt.outcome]?.[3]}
                                    </td>
                                    <td className={tdNum}>
                                        <Figure value={attempt.http_status} />
                                    </td>
                                    <td
                                        className={`${tdNum} hidden sm:table-cell`}
                                    >
                                        <Figure value={attempt.revision_seen} />
                                    </td>
                                    <td className={`${tdNum} text-ink-soft`}>
                                        {attempt.duration_ms.toLocaleString(
                                            "en-US",
                                        )}{" "}
                                        ms
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>
        </LedgerShell>
    );
}

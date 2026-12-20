import { Head, Link } from "@inertiajs/react";
import {
    Figure,
    LedgerShell,
    Moment,
    OutcomeStamp,
    Sheet,
    StatusStamp,
    outcomeMeaning,
    statusMeaning,
    td,
    tdNum,
    th,
    thNum,
} from "../../Components/Ledger";
import type { Attempt, ProfileDetail } from "../../types/fansapi";

interface Props {
    profile: ProfileDetail;
    attempts: Attempt[];
}

export default function Show({ profile, attempts }: Props) {
    const entries: [string, React.ReactNode][] = [
        ["Status", <StatusStamp status={profile.status} />],
        ["Likes", <Figure value={profile.likes} />],
        ["Revision", <Figure value={profile.revision} />],
        [
            "Consecutive failures",
            <Figure value={profile.consecutive_failures} />,
        ],
        [
            "Last failure code",
            profile.last_failure_code ?? (
                <span className="text-ink-soft">none</span>
            ),
        ],
        ["Last success", <Moment value={profile.last_succeeded_at} />],
        ["Last attempt", <Moment value={profile.last_attempted_at} />],
        ["Last failure", <Moment value={profile.last_failed_at} />],
        [
            "Next due",
            <Moment
                value={profile.next_refresh_due_at}
                empty="not scheduled"
            />,
        ],
    ];

    return (
        <LedgerShell
            title={profile.username}
            active="/profiles"
            intro={
                <>
                    {statusMeaning[profile.status]} Below is the stored state,
                    then every refresh attempt newest first. Each row is written
                    by the job itself, which is how the workload report tells a
                    real refresh from a job that merely finished.
                </>
            }
        >
            <Head title={profile.username} />
            <p className="-mt-4 mb-6 text-sm text-ink-soft">
                {profile.display_name ?? "No display name"} ·{" "}
                <Link href="/profiles">All profiles</Link>
            </p>

            <dl className="mb-10 grid border-t border-l border-rule-strong bg-sheet text-sm sm:grid-cols-3">
                {entries.map(([label, value]) => (
                    <div
                        key={label}
                        className="flex items-baseline justify-between gap-4 border-r border-b border-rule-strong px-3 py-2 sm:block"
                    >
                        <dt className="text-xs font-semibold text-ink-soft">
                            {label}
                        </dt>
                        <dd className="sm:mt-1">{value}</dd>
                    </div>
                ))}
            </dl>

            <h2 className="mb-3 text-lg font-semibold">
                Attempts, newest first
            </h2>
            {attempts.length === 0 ? (
                <p className="border border-dashed border-rule-strong bg-sheet px-4 py-8 text-sm text-ink-soft">
                    No refresh has been attempted yet.
                </p>
            ) : (
                <Sheet caption="Last 50 refresh attempts, newest first">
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
                                What happened
                            </th>
                            <th scope="col" className={thNum}>
                                HTTP
                            </th>
                            <th
                                scope="col"
                                className={`${thNum} hidden sm:table-cell`}
                            >
                                Revision seen
                            </th>
                            <th scope="col" className={thNum}>
                                ms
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
                                    <OutcomeStamp outcome={attempt.outcome} />
                                </td>
                                <td
                                    className={`${td} hidden text-ink-soft md:table-cell`}
                                >
                                    {outcomeMeaning[attempt.outcome]}
                                </td>
                                <td className={tdNum}>
                                    <Figure value={attempt.http_status} />
                                </td>
                                <td className={`${tdNum} hidden sm:table-cell`}>
                                    <Figure value={attempt.revision_seen} />
                                </td>
                                <td className={tdNum}>
                                    <Figure value={attempt.duration_ms} />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Sheet>
            )}
        </LedgerShell>
    );
}

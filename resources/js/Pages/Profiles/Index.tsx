import { Form, Head, Link } from "@inertiajs/react";
import {
    Figure,
    Legend,
    LedgerShell,
    Moment,
    Sheet,
    StatusStamp,
    statusMeaning,
    td,
    tdNum,
    th,
    thNum,
} from "../../Components/Ledger";
import type { ProfileListItem } from "../../types/fansapi";

interface Props {
    filters: { q: string | null };
    profiles: {
        data: ProfileListItem[];
        next_page_url: string | null;
        prev_page_url: string | null;
    };
}

export default function Index({ filters, profiles }: Props) {
    return (
        <LedgerShell
            title="Profiles"
            active="/profiles"
            intro={
                <>
                    Every tracked profile and the likes count the refresh system
                    stored for it. A value only changes when an upstream
                    response with a newer revision is applied, so likes never
                    drop to 0 because a request failed. Open a profile to see
                    every attempt behind its number.
                </>
            }
        >
            <Head title="Profiles" />
            <Form
                action="/profiles"
                method="get"
                className="mb-6 flex max-w-xl gap-2"
            >
                <label htmlFor="q" className="sr-only">
                    Search by username or display name
                </label>
                <input
                    id="q"
                    name="q"
                    type="search"
                    maxLength={100}
                    defaultValue={filters.q ?? ""}
                    placeholder="Search username or display name"
                    className="min-w-0 flex-1 border border-rule-strong bg-sheet px-3 py-2 text-sm placeholder:text-ink-soft"
                />
                <button
                    type="submit"
                    className="border border-ink bg-ink px-4 py-2 text-sm font-semibold text-sheet hover:bg-ledger"
                >
                    Search
                </button>
            </Form>

            <Legend
                title="Status, computed on the server from the clock"
                items={(["fresh", "stale", "failing"] as const).map(
                    (status) => [
                        <StatusStamp status={status} />,
                        statusMeaning[status] ?? "",
                    ],
                )}
            />

            {profiles.data.length === 0 ? (
                <p className="border border-dashed border-rule-strong bg-sheet px-4 py-8 text-sm text-ink-soft">
                    {filters.q
                        ? `No profile matches "${filters.q}".`
                        : "No profiles are tracked yet. Run the seeder or a workload."}
                </p>
            ) : (
                <Sheet caption="Tracked profiles, 25 per page">
                    <thead>
                        <tr>
                            <th scope="col" className={th}>
                                Profile
                            </th>
                            <th scope="col" className={th}>
                                Status
                            </th>
                            <th scope="col" className={thNum}>
                                Likes
                            </th>
                            <th
                                scope="col"
                                className={`${thNum} hidden sm:table-cell`}
                            >
                                Revision
                            </th>
                            <th
                                scope="col"
                                className={`${th} hidden md:table-cell`}
                            >
                                Last success
                            </th>
                            <th
                                scope="col"
                                className={`${th} hidden md:table-cell`}
                            >
                                Next due
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {profiles.data.map((profile) => (
                            <tr key={profile.id} className="hover:bg-canvas">
                                <td className={td}>
                                    <Link
                                        href={`/profiles/${profile.id}`}
                                        className="font-semibold"
                                    >
                                        {profile.username}
                                    </Link>
                                    {profile.display_name && (
                                        <div className="text-xs text-ink-soft">
                                            {profile.display_name}
                                        </div>
                                    )}
                                </td>
                                <td className={td}>
                                    <StatusStamp status={profile.status} />
                                </td>
                                <td className={tdNum}>
                                    <Figure value={profile.likes} />
                                </td>
                                <td className={`${tdNum} hidden sm:table-cell`}>
                                    <Figure value={profile.revision} />
                                </td>
                                <td className={`${td} hidden md:table-cell`}>
                                    <Moment value={profile.last_succeeded_at} />
                                </td>
                                <td className={`${td} hidden md:table-cell`}>
                                    <Moment
                                        value={profile.next_refresh_due_at}
                                        empty="not scheduled"
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Sheet>
            )}

            <nav
                aria-label="Pages"
                className="mt-4 flex justify-between text-sm"
            >
                {profiles.prev_page_url ? (
                    <Link href={profiles.prev_page_url}>Previous page</Link>
                ) : (
                    <span />
                )}
                {profiles.next_page_url && (
                    <Link href={profiles.next_page_url}>Next page</Link>
                )}
            </nav>
        </LedgerShell>
    );
}

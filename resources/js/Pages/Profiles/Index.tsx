import { Form, Head, Link } from "@inertiajs/react";
import { Icon } from "../../Components/Icons";
import {
    Avatar,
    Card,
    Empty,
    Figure,
    LedgerShell,
    Moment,
    StatusBadge,
    Table,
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

const pager =
    "inline-flex items-center gap-1.5 rounded-lg border border-rule bg-sheet px-3 py-1.5 text-sm font-medium transition-colors duration-150 hover:border-rule-strong";

export default function Index({ filters, profiles }: Props) {
    return (
        <LedgerShell
            title="Profiles"
            subtitle="Likes only change when a newer revision arrives."
            active="/profiles"
            aside={
                <Form
                    action="/profiles"
                    method="get"
                    className="flex w-full gap-2 sm:w-96"
                    role="search"
                >
                    <label htmlFor="q" className="sr-only">
                        Search by username or display name
                    </label>
                    <div className="relative min-w-0 flex-1">
                        <Icon
                            name="search"
                            className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft"
                        />
                        <input
                            id="q"
                            name="q"
                            type="search"
                            maxLength={100}
                            defaultValue={filters.q ?? ""}
                            placeholder="Search profiles"
                            className="w-full rounded-lg border border-rule-strong bg-sheet py-2 pr-3 pl-9 text-sm placeholder:text-ink-soft"
                        />
                    </div>
                    <button
                        type="submit"
                        className="rounded-lg bg-ink px-4 py-2 text-sm font-semibold text-sheet transition-colors duration-150 hover:bg-ledger"
                    >
                        Search
                    </button>
                </Form>
            }
        >
            <Head title="Profiles" />

            <Card>
                {profiles.data.length === 0 ? (
                    <Empty
                        icon={filters.q ? "search" : "inbox"}
                        title={
                            filters.q
                                ? `No match for "${filters.q}"`
                                : "No profiles yet"
                        }
                    >
                        {filters.q
                            ? "Try a shorter part of the username."
                            : "Run the seeder or start a workload."}
                    </Empty>
                ) : (
                    <Table caption="Tracked profiles, 25 per page">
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
                                    className={`${th} hidden lg:table-cell`}
                                >
                                    Next refresh
                                </th>
                                <th scope="col" className={`${th} w-10`}>
                                    <span className="sr-only">Open</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {profiles.data.map((profile) => (
                                <tr
                                    key={profile.id}
                                    className="group transition-colors duration-150 hover:bg-canvas/70"
                                >
                                    <td className={td}>
                                        <div className="flex items-center gap-3">
                                            <Avatar name={profile.username} />
                                            <div className="min-w-0">
                                                <Link
                                                    href={`/profiles/${profile.id}`}
                                                    prefetch
                                                    className="font-semibold no-underline group-hover:underline"
                                                >
                                                    {profile.username}
                                                </Link>
                                                {profile.display_name &&
                                                    profile.display_name !==
                                                        profile.username && (
                                                        <div className="truncate text-xs text-ink-soft">
                                                            {
                                                                profile.display_name
                                                            }
                                                        </div>
                                                    )}
                                            </div>
                                        </div>
                                    </td>
                                    <td className={td}>
                                        <StatusBadge status={profile.status} />
                                    </td>
                                    <td className={`${tdNum} font-semibold`}>
                                        <Figure value={profile.likes} />
                                    </td>
                                    <td
                                        className={`${tdNum} hidden text-ink-soft sm:table-cell`}
                                    >
                                        <Figure value={profile.revision} />
                                    </td>
                                    <td
                                        className={`${td} hidden md:table-cell`}
                                    >
                                        <Moment
                                            value={profile.last_succeeded_at}
                                        />
                                    </td>
                                    <td
                                        className={`${td} hidden lg:table-cell`}
                                    >
                                        <Moment
                                            value={profile.next_refresh_due_at}
                                            empty="Not scheduled"
                                        />
                                    </td>
                                    <td className={`${td} text-ink-soft`}>
                                        <Icon
                                            name="chevron"
                                            className="size-4 transition-transform duration-150 group-hover:translate-x-0.5"
                                        />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </Table>
                )}
            </Card>

            {(profiles.prev_page_url || profiles.next_page_url) && (
                <nav aria-label="Pages" className="mt-4 flex justify-between">
                    {profiles.prev_page_url ? (
                        <Link
                            href={profiles.prev_page_url}
                            prefetch
                            className={pager}
                        >
                            <Icon name="back" /> Previous
                        </Link>
                    ) : (
                        <span />
                    )}
                    {profiles.next_page_url && (
                        <Link
                            href={profiles.next_page_url}
                            prefetch
                            className={pager}
                        >
                            Next <Icon name="chevron" />
                        </Link>
                    )}
                </nav>
            )}
        </LedgerShell>
    );
}

import { Form, Head, usePoll } from "@inertiajs/react";
import { useEffect } from "react";
import { Icon, type IconName } from "../../Components/Icons";
import {
    Badge,
    Card,
    Empty,
    Figure,
    LedgerShell,
    Moment,
    Table,
    td,
    tdNum,
    th,
    thNum,
} from "../../Components/Ledger";
import type {
    WorkloadCounters,
    WorkloadDefaults,
    WorkloadMode,
    WorkloadRun,
} from "../../types/fansapi";

interface Props {
    runs: WorkloadRun[];
    active: WorkloadCounters | null;
    can_run: boolean;
    defaults: WorkloadDefaults;
}

const modes: Record<
    WorkloadMode,
    { label: string; note: string; icon: IconName }
> = {
    legacy: { label: "Legacy", note: "Incident code", icon: "alert" },
    fixed: { label: "Fixed", note: "Guarded refresh", icon: "shield" },
};

const fields: {
    name: keyof Omit<WorkloadDefaults, "mode">;
    label: string;
    min: number;
    max: number;
}[] = [
    { name: "busy_jobs", label: "Busy profiles", min: 1, max: 500 },
    { name: "calm_profiles", label: "Calm profiles", min: 1, max: 500 },
    { name: "rate_limit_seconds", label: "Rate limit (s)", min: 0, max: 600 },
    { name: "seed", label: "Seed", min: 0, max: 4294967295 },
    { name: "latency_min_ms", label: "Latency min (ms)", min: 0, max: 5000 },
    { name: "latency_max_ms", label: "Latency max (ms)", min: 0, max: 5000 },
];

function Verdict({ run }: { run: WorkloadRun }) {
    return run.completed_jobs === run.true_successes ? (
        <Badge
            tone="good"
            icon="check"
            label="Balanced"
            hint="Every finished job stored real data"
        />
    ) : (
        <Badge
            tone="bad"
            icon="alert"
            label="Unproven"
            hint="Jobs finished without storing real data"
        />
    );
}

function Gap({ run }: { run: WorkloadRun }) {
    const gap = run.completed_jobs - run.true_successes;

    return gap === 0 ? (
        <span className="text-ink-soft">0</span>
    ) : (
        <span className="font-semibold text-debit">
            {gap.toLocaleString("en-US")}
        </span>
    );
}

function Bar({ run }: { run: WorkloadRun }) {
    const total = Math.max(run.completed_jobs, run.true_successes, 1);
    const real = (run.true_successes / total) * 100;

    return (
        <svg
            viewBox="0 0 100 6"
            preserveAspectRatio="none"
            className="h-2 w-full overflow-hidden rounded-full"
            aria-hidden="true"
        >
            <rect width="100" height="6" className="fill-debit-wash" />
            <rect width={real} height="6" className="fill-ledger" />
        </svg>
    );
}

function CompareCard({
    mode,
    run,
}: {
    mode: WorkloadMode;
    run: WorkloadRun | undefined;
}) {
    return (
        <Card
            title={
                <>
                    {modes[mode].label}
                    <span className="font-normal text-ink-soft">
                        {run ? `· run #${run.id}` : ""}
                    </span>
                </>
            }
            icon={modes[mode].icon}
            action={run && <Verdict run={run} />}
        >
            {run ? (
                <div className="px-5 py-5">
                    <dl className="grid grid-cols-3 gap-4">
                        {(
                            [
                                [
                                    "Jobs finished",
                                    <Figure value={run.completed_jobs} />,
                                ],
                                [
                                    "Really refreshed",
                                    <Figure value={run.true_successes} />,
                                ],
                                ["Unproven", <Gap run={run} />],
                            ] as const
                        ).map(([label, value]) => (
                            <div key={label}>
                                <dt className="text-xs font-semibold text-ink-soft">
                                    {label}
                                </dt>
                                <dd className="mt-1 text-3xl font-semibold tracking-tight">
                                    {value}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    <div className="mt-5">
                        <Bar run={run} />
                        <div className="mt-2 flex justify-between text-xs text-ink-soft">
                            <span className="flex items-center gap-1.5">
                                <span className="size-2 rounded-full bg-ledger" />{" "}
                                Real
                            </span>
                            <span className="flex items-center gap-1.5">
                                <span className="size-2 rounded-full bg-debit-wash ring-1 ring-debit/40" />{" "}
                                Unproven
                            </span>
                        </div>
                    </div>
                </div>
            ) : (
                <Empty
                    icon="play"
                    title={`No ${modes[mode].label.toLowerCase()} run yet`}
                >
                    Start one to compare.
                </Empty>
            )}
        </Card>
    );
}

export default function Show({ runs, active, can_run, defaults }: Props) {
    const { start, stop } = usePoll(
        2000,
        { only: ["runs", "active"] },
        { autoStart: false },
    );

    useEffect(() => {
        if (active) {
            start();
        } else {
            stop();
        }
    }, [active, start, stop]);

    const latest = (mode: WorkloadMode) =>
        runs.find((run) => run.mode === mode && run.finished_at !== null);

    return (
        <LedgerShell
            title="Workload"
            subtitle="Legacy vs fixed on the same seeded load."
            active="/workload"
        >
            <Head title="Workload" />

            <div className="mb-6 grid gap-6 lg:grid-cols-2">
                <CompareCard mode="legacy" run={latest("legacy")} />
                <CompareCard mode="fixed" run={latest("fixed")} />
            </div>

            <div className="grid gap-6 xl:grid-cols-[minmax(0,26rem)_minmax(0,1fr)]">
                <div className="flex flex-col gap-6">
                    <Card
                        title="Active run"
                        icon="bolt"
                        action={
                            active && (
                                <span className="flex items-center gap-2 text-xs text-ink-soft">
                                    <span className="size-2 animate-pulse rounded-full bg-ledger" />{" "}
                                    Live
                                </span>
                            )
                        }
                    >
                        {active ? (
                            <dl
                                aria-live="polite"
                                className="grid grid-cols-2 gap-px bg-rule sm:grid-cols-3 xl:grid-cols-2"
                            >
                                {(
                                    [
                                        [
                                            "Run",
                                            `#${active.run_id} ${modes[active.mode].label}`,
                                        ],
                                        [
                                            "Pending",
                                            <Figure value={active.pending} />,
                                        ],
                                        [
                                            "Jobs finished",
                                            <Figure
                                                value={active.completed_jobs}
                                            />,
                                        ],
                                        [
                                            "Really refreshed",
                                            <Figure
                                                value={active.true_successes}
                                            />,
                                        ],
                                        [
                                            "Oldest wait (ms)",
                                            <Figure
                                                value={
                                                    active.oldest_pending_age_ms
                                                }
                                            />,
                                        ],
                                    ] as const
                                ).map(([label, value]) => (
                                    <div
                                        key={label}
                                        className="bg-sheet px-5 py-3"
                                    >
                                        <dt className="text-xs font-semibold text-ink-soft">
                                            {label}
                                        </dt>
                                        <dd className="mt-0.5 text-lg font-semibold">
                                            {value}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                        ) : (
                            <p className="px-5 py-4 text-sm text-ink-soft">
                                No run active.
                            </p>
                        )}
                    </Card>

                    {can_run && (
                        <Card title="Start a run" icon="play">
                            <Form
                                action="/workload/runs"
                                method="post"
                                className="p-5"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <fieldset className="mb-5">
                                            <legend className="mb-2 text-xs font-semibold text-ink-soft">
                                                Handler
                                            </legend>
                                            <div className="grid grid-cols-2 gap-3">
                                                {(
                                                    ["legacy", "fixed"] as const
                                                ).map((mode) => (
                                                    <label
                                                        key={mode}
                                                        className="flex cursor-pointer items-center gap-3 rounded-lg border border-rule-strong p-3 transition-colors duration-150 hover:bg-canvas has-checked:border-ledger has-checked:bg-ledger-wash has-focus-visible:outline-2 has-focus-visible:outline-ledger"
                                                    >
                                                        <input
                                                            type="radio"
                                                            name="mode"
                                                            value={mode}
                                                            defaultChecked={
                                                                defaults.mode ===
                                                                mode
                                                            }
                                                            className="sr-only"
                                                        />
                                                        <Icon
                                                            name={
                                                                modes[mode].icon
                                                            }
                                                            className="size-5 text-ledger"
                                                        />
                                                        <span>
                                                            <span className="block text-sm font-semibold">
                                                                {
                                                                    modes[mode]
                                                                        .label
                                                                }
                                                            </span>
                                                            <span className="block text-xs text-ink-soft">
                                                                {
                                                                    modes[mode]
                                                                        .note
                                                                }
                                                            </span>
                                                        </span>
                                                    </label>
                                                ))}
                                            </div>
                                        </fieldset>
                                        <div className="grid grid-cols-2 gap-x-3 gap-y-4">
                                            {fields.map((field) => (
                                                <label
                                                    key={field.name}
                                                    className="text-xs font-semibold text-ink-soft"
                                                >
                                                    {field.label}
                                                    <input
                                                        type="number"
                                                        name={field.name}
                                                        min={field.min}
                                                        max={field.max}
                                                        required
                                                        defaultValue={
                                                            defaults[field.name]
                                                        }
                                                        aria-invalid={
                                                            errors[field.name]
                                                                ? true
                                                                : undefined
                                                        }
                                                        className="mt-1 block w-full rounded-lg border border-rule-strong bg-sheet px-3 py-2 text-right text-sm font-normal text-ink aria-invalid:border-debit"
                                                    />
                                                    {errors[field.name] && (
                                                        <span className="mt-1 block font-normal text-debit">
                                                            {errors[field.name]}
                                                        </span>
                                                    )}
                                                </label>
                                            ))}
                                        </div>
                                        {errors.mode && (
                                            <p className="mt-2 text-xs text-debit">
                                                {errors.mode}
                                            </p>
                                        )}
                                        <button
                                            type="submit"
                                            disabled={
                                                processing || active !== null
                                            }
                                            className="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-ink px-4 py-2.5 text-sm font-semibold text-sheet transition-colors duration-150 hover:bg-ledger disabled:cursor-not-allowed disabled:bg-rule disabled:text-ink-soft"
                                        >
                                            <Icon
                                                name={active ? "clock" : "play"}
                                            />
                                            {active
                                                ? "A run is in progress"
                                                : processing
                                                  ? "Starting"
                                                  : "Start run"}
                                        </button>
                                    </>
                                )}
                            </Form>
                        </Card>
                    )}
                </div>

                <Card
                    title="Runs"
                    icon="history"
                    action={
                        <span className="text-xs text-ink-soft">Last 10</span>
                    }
                >
                    {runs.length === 0 ? (
                        <Empty icon="inbox" title="No runs yet">
                            Start one, or run php artisan workload:run.
                        </Empty>
                    ) : (
                        <Table caption="Last 10 workload runs, newest first">
                            <thead>
                                <tr>
                                    <th scope="col" className={th}>
                                        Run
                                    </th>
                                    <th scope="col" className={th}>
                                        Result
                                    </th>
                                    <th
                                        scope="col"
                                        className={`${th} hidden md:table-cell`}
                                    >
                                        Started
                                    </th>
                                    <th
                                        scope="col"
                                        className={`${thNum} hidden sm:table-cell`}
                                    >
                                        Busy / calm
                                    </th>
                                    <th scope="col" className={thNum}>
                                        Finished
                                    </th>
                                    <th scope="col" className={thNum}>
                                        Real
                                    </th>
                                    <th scope="col" className={thNum}>
                                        Unproven
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {runs.map((run) => (
                                    <tr
                                        key={run.id}
                                        className="transition-colors duration-150 hover:bg-canvas/70"
                                    >
                                        <td className={td}>
                                            <span className="flex items-center gap-2 font-semibold">
                                                <Icon
                                                    name={modes[run.mode].icon}
                                                    className="size-4 text-ink-soft"
                                                />
                                                #{run.id}{" "}
                                                {modes[run.mode].label}
                                            </span>
                                        </td>
                                        <td className={td}>
                                            {run.finished_at ? (
                                                <Verdict run={run} />
                                            ) : (
                                                <Badge
                                                    tone="mute"
                                                    icon="clock"
                                                    label="Running"
                                                />
                                            )}
                                        </td>
                                        <td
                                            className={`${td} hidden md:table-cell`}
                                        >
                                            <Moment value={run.started_at} />
                                        </td>
                                        <td
                                            className={`${tdNum} hidden text-ink-soft sm:table-cell`}
                                        >
                                            {run.busy_jobs} /{" "}
                                            {run.calm_profiles}
                                        </td>
                                        <td className={tdNum}>
                                            <Figure
                                                value={run.completed_jobs}
                                            />
                                        </td>
                                        <td className={tdNum}>
                                            <Figure
                                                value={run.true_successes}
                                            />
                                        </td>
                                        <td className={tdNum}>
                                            <Gap run={run} />
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </Table>
                    )}
                </Card>
            </div>
        </LedgerShell>
    );
}

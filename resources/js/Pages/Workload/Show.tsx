import { Form, Head, usePoll } from "@inertiajs/react";
import { useEffect } from "react";
import {
    Figure,
    LedgerShell,
    Moment,
    Sheet,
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

const modes: Record<WorkloadMode, { label: string; meaning: string }> = {
    legacy: {
        label: "Legacy handler",
        meaning:
            "The code from the incident. Every job finishes, even when it stored a wrong value.",
    },
    fixed: {
        label: "Fixed handler",
        meaning:
            "Revision guard, retry rules and account cooldowns. A job only counts when it stored real data.",
    },
};

const fields: {
    name: keyof Omit<WorkloadDefaults, "mode">;
    label: string;
    help: string;
    min: number;
    max: number;
}[] = [
    {
        name: "busy_jobs",
        label: "Busy profiles",
        help: "On one account that hits a rate limit",
        min: 1,
        max: 500,
    },
    {
        name: "calm_profiles",
        label: "Calm profiles",
        help: "On a second account that never does",
        min: 1,
        max: 500,
    },
    {
        name: "rate_limit_seconds",
        label: "Rate limit, s",
        help: "How long the busy account gets 429",
        min: 0,
        max: 600,
    },
    {
        name: "latency_min_ms",
        label: "Latency min, ms",
        help: "Fake upstream response time",
        min: 0,
        max: 5000,
    },
    {
        name: "latency_max_ms",
        label: "Latency max, ms",
        help: "Must be at least the minimum",
        min: 0,
        max: 5000,
    },
    {
        name: "seed",
        label: "Seed",
        help: "Same seed, same run",
        min: 0,
        max: 4294967295,
    },
];

function Gap({
    completed,
    successes,
}: {
    completed: number;
    successes: number;
}) {
    const gap = completed - successes;

    return gap === 0 ? (
        <span className="text-ledger">balanced</span>
    ) : (
        <span className="font-semibold text-debit">
            {gap > 0 ? "+" : ""}
            {gap.toLocaleString("en-US")} unproven
        </span>
    );
}

function latest(
    runs: WorkloadRun[],
    mode: WorkloadMode,
): WorkloadRun | undefined {
    return runs.find((run) => run.mode === mode && run.finished_at !== null);
}

function Verdict({ run }: { run: WorkloadRun }) {
    const gap = run.completed_jobs - run.true_successes;

    return gap === 0 ? (
        <p className="text-ledger">Every finished job is a real refresh.</p>
    ) : (
        <p className="font-semibold text-debit">
            {run.completed_jobs} jobs reported done, {run.true_successes}{" "}
            profiles actually updated.
        </p>
    );
}

function Comparison({ runs }: { runs: WorkloadRun[] }) {
    const columns = (["legacy", "fixed"] as const).map((mode) => ({
        mode,
        run: latest(runs, mode),
    }));
    const rows: [string, string, (run: WorkloadRun) => React.ReactNode][] = [
        [
            "Jobs that finished",
            "What the old dashboards counted",
            (run) => <Figure value={run.completed_jobs} />,
        ],
        [
            "Profiles really refreshed",
            "Attempts that stored a newer revision",
            (run) => <Figure value={run.true_successes} />,
        ],
        [
            "Finished without a refresh",
            "Jobs that looked fine and were not",
            (run) => (
                <Gap
                    completed={run.completed_jobs}
                    successes={run.true_successes}
                />
            ),
        ],
    ];

    return (
        <section aria-labelledby="comparison" className="mb-12">
            <h2 id="comparison" className="mb-1 text-lg font-semibold">
                The incident, measured
            </h2>
            <p className="mb-4 max-w-3xl text-sm text-ink-soft">
                The latest finished run of each handler on the same seeded
                workload. If only finished jobs are counted, both look healthy.
                Counting real refreshes shows the difference.
            </p>
            <div className="grid border-t border-l border-rule-strong bg-sheet md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)]">
                <div className="hidden border-r border-b border-rule-strong px-4 py-3 md:block" />
                {columns.map(({ mode, run }) => (
                    <div
                        key={mode}
                        className="border-r border-b border-rule-strong px-4 py-3"
                    >
                        <h3 className="font-semibold">
                            {modes[mode].label}
                            {run && (
                                <span className="ml-2 text-sm font-normal text-ink-soft">
                                    run #{run.id}
                                </span>
                            )}
                        </h3>
                        <p className="mt-1 text-sm text-ink-soft">
                            {modes[mode].meaning}
                        </p>
                    </div>
                ))}
                {rows.map(([label, hint, value]) => (
                    <div key={label} className="contents">
                        <div className="border-r border-b border-rule-strong bg-canvas px-4 py-3 md:bg-transparent">
                            <div className="text-sm font-semibold">{label}</div>
                            <div className="text-xs text-ink-soft">{hint}</div>
                        </div>
                        {columns.map(({ mode, run }) => (
                            <div
                                key={mode}
                                className="flex items-baseline justify-between gap-3 border-r border-b border-rule-strong px-4 py-3 text-lg md:block md:text-right"
                            >
                                <span className="text-xs text-ink-soft md:hidden">
                                    {modes[mode].label}
                                </span>
                                {run ? (
                                    value(run)
                                ) : (
                                    <span className="text-sm text-ink-soft">
                                        no finished run
                                    </span>
                                )}
                            </div>
                        ))}
                    </div>
                ))}
                <div className="hidden border-r border-b border-rule-strong px-4 py-3 text-sm font-semibold md:block">
                    Verdict
                </div>
                {columns.map(({ mode, run }) => (
                    <div
                        key={mode}
                        className="border-r border-b border-rule-strong px-4 py-3 text-sm"
                    >
                        {run ? (
                            <Verdict run={run} />
                        ) : (
                            <p className="text-ink-soft">
                                Start a {mode} run below, or run php artisan
                                workload:run --mode={mode}.
                            </p>
                        )}
                    </div>
                ))}
            </div>
        </section>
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

    return (
        <LedgerShell
            title="Workload"
            active="/workload"
            intro={
                <>
                    A seeded, repeatable load against the fake upstream: busy
                    profiles on an account that gets rate limited, calm profiles
                    on one that does not. Run it with the legacy handler and
                    then the fixed one, and compare what each claims against
                    what it actually stored.
                </>
            }
        >
            <Head title="Workload" />

            <Comparison runs={runs} />

            <section aria-labelledby="active-run" className="mb-12">
                <h2 id="active-run" className="mb-1 text-lg font-semibold">
                    Active run
                </h2>
                {active ? (
                    <>
                        <p className="mb-4 text-sm text-ink-soft">
                            {modes[active.mode].label}. Counters refresh every 2
                            seconds until nothing is pending.
                        </p>
                        <dl
                            aria-live="polite"
                            className="grid grid-cols-2 border-t border-l border-rule-strong bg-sheet text-sm sm:grid-cols-5"
                        >
                            {(
                                [
                                    ["Run", `#${active.run_id} ${active.mode}`],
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
                                        "Oldest waiting, ms",
                                        <Figure
                                            value={active.oldest_pending_age_ms}
                                        />,
                                    ],
                                ] as const
                            ).map(([label, value]) => (
                                <div
                                    key={label}
                                    className="border-r border-b border-rule-strong px-3 py-2"
                                >
                                    <dt className="text-xs font-semibold text-ink-soft">
                                        {label}
                                    </dt>
                                    <dd className="mt-1 text-base">{value}</dd>
                                </div>
                            ))}
                        </dl>
                    </>
                ) : (
                    <p className="text-sm text-ink-soft">
                        No run is active. Counters refresh every 2 seconds while
                        one runs.
                    </p>
                )}
            </section>

            {can_run && (
                <section aria-labelledby="start-run" className="mb-12">
                    <h2 id="start-run" className="mb-1 text-lg font-semibold">
                        Start a run
                    </h2>
                    <p className="mb-4 text-sm text-ink-soft">
                        The defaults are the ones the results in the README were
                        measured with. One run at a time.
                    </p>
                    <Form
                        action="/workload/runs"
                        method="post"
                        className="border border-rule-strong bg-sheet p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <fieldset className="mb-5">
                                    <legend className="mb-2 text-xs font-semibold text-ink-soft">
                                        Handler
                                    </legend>
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        {(["legacy", "fixed"] as const).map(
                                            (mode) => (
                                                <label
                                                    key={mode}
                                                    className="flex cursor-pointer gap-3 border border-rule-strong p-3 has-checked:border-ledger has-checked:bg-canvas"
                                                >
                                                    <input
                                                        type="radio"
                                                        name="mode"
                                                        value={mode}
                                                        defaultChecked={
                                                            defaults.mode ===
                                                            mode
                                                        }
                                                        className="mt-1"
                                                    />
                                                    <span>
                                                        <span className="block text-sm font-semibold">
                                                            {modes[mode].label}
                                                        </span>
                                                        <span className="block text-sm text-ink-soft">
                                                            {
                                                                modes[mode]
                                                                    .meaning
                                                            }
                                                        </span>
                                                    </span>
                                                </label>
                                            ),
                                        )}
                                    </div>
                                </fieldset>
                                <div className="grid grid-cols-2 gap-x-3 gap-y-4 sm:grid-cols-3 lg:grid-cols-6">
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
                                                className="mt-1 block w-full border border-rule-strong bg-sheet px-2 py-1.5 text-right text-sm font-normal text-ink aria-invalid:border-debit"
                                            />
                                            <span className="mt-1 block font-normal">
                                                {field.help}
                                            </span>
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
                                    disabled={processing || active !== null}
                                    className="mt-5 border border-ink bg-ink px-4 py-2 text-sm font-semibold text-sheet hover:bg-ledger disabled:cursor-not-allowed disabled:border-rule-strong disabled:bg-rule disabled:text-ink-soft"
                                >
                                    {active
                                        ? "A run is in progress"
                                        : processing
                                          ? "Starting"
                                          : "Start run"}
                                </button>
                            </>
                        )}
                    </Form>
                </section>
            )}

            <h2 className="mb-1 text-lg font-semibold">Last 10 runs</h2>
            <p className="mb-4 text-sm text-ink-soft">
                Red means jobs finished without storing real data. Balanced
                means every finished job was a real refresh.
            </p>
            {runs.length === 0 ? (
                <p className="border border-dashed border-rule-strong bg-sheet px-4 py-8 text-sm text-ink-soft">
                    No runs yet. Start one above or run php artisan
                    workload:run.
                </p>
            ) : (
                <Sheet caption="Last 10 workload runs, newest first, with finished jobs reconciled against real refreshes">
                    <thead>
                        <tr>
                            <th scope="col" className={th}>
                                Run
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
                                Jobs finished
                            </th>
                            <th scope="col" className={thNum}>
                                Really refreshed
                            </th>
                            <th scope="col" className={thNum}>
                                Difference
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        {runs.map((run) => (
                            <tr key={run.id}>
                                <td className={td}>
                                    <span className="font-semibold">
                                        #{run.id}
                                    </span>{" "}
                                    {run.mode}
                                    <div className="text-xs text-ink-soft">
                                        {run.finished_at
                                            ? "finished"
                                            : "running"}{" "}
                                        · seed {run.seed}
                                    </div>
                                </td>
                                <td className={`${td} hidden md:table-cell`}>
                                    <Moment value={run.started_at} />
                                </td>
                                <td className={`${tdNum} hidden sm:table-cell`}>
                                    {run.busy_jobs} / {run.calm_profiles}
                                </td>
                                <td className={tdNum}>
                                    <Figure value={run.completed_jobs} />
                                </td>
                                <td className={tdNum}>
                                    <Figure value={run.true_successes} />
                                </td>
                                <td className={tdNum}>
                                    <Gap
                                        completed={run.completed_jobs}
                                        successes={run.true_successes}
                                    />
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </Sheet>
            )}
        </LedgerShell>
    );
}

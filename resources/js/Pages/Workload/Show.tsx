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
    WorkloadRun,
} from "../../types/fansapi";

interface Props {
    runs: WorkloadRun[];
    active: WorkloadCounters | null;
    can_run: boolean;
    defaults: WorkloadDefaults;
}

const fields: {
    name: keyof Omit<WorkloadDefaults, "mode">;
    label: string;
    min: number;
    max: number;
}[] = [
    { name: "seed", label: "Seed", min: 0, max: 4294967295 },
    { name: "busy_jobs", label: "Busy jobs", min: 1, max: 500 },
    { name: "calm_profiles", label: "Calm profiles", min: 1, max: 500 },
    { name: "rate_limit_seconds", label: "Rate limit s", min: 0, max: 600 },
    { name: "latency_min_ms", label: "Latency min ms", min: 0, max: 5000 },
    { name: "latency_max_ms", label: "Latency max ms", min: 0, max: 5000 },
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
        <LedgerShell title="Workload" active="/workload">
            <Head title="Workload" />

            <section aria-labelledby="active-run" className="mb-10">
                <h2 id="active-run" className="mb-3 text-lg font-semibold">
                    Active run
                </h2>
                {active ? (
                    <dl
                        aria-live="polite"
                        className="grid grid-cols-2 border-t border-l border-rule-strong bg-sheet text-sm sm:grid-cols-5"
                    >
                        {(
                            [
                                ["Run", `#${active.run_id} ${active.mode}`],
                                ["Pending", <Figure value={active.pending} />],
                                [
                                    "Completed jobs",
                                    <Figure value={active.completed_jobs} />,
                                ],
                                [
                                    "True successes",
                                    <Figure value={active.true_successes} />,
                                ],
                                [
                                    "Oldest pending ms",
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
                ) : (
                    <p className="text-sm text-ink-soft">
                        No run is active. Counters refresh every 2 seconds while
                        one runs.
                    </p>
                )}
            </section>

            {can_run && (
                <section aria-labelledby="start-run" className="mb-10">
                    <h2 id="start-run" className="mb-3 text-lg font-semibold">
                        Start a run
                    </h2>
                    <Form
                        action="/workload/runs"
                        method="post"
                        className="border border-rule-strong bg-sheet p-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <fieldset className="mb-4 flex gap-6 text-sm">
                                    <legend className="mb-2 text-xs font-semibold text-ink-soft">
                                        Mode
                                    </legend>
                                    {(["fixed", "legacy"] as const).map(
                                        (mode) => (
                                            <label
                                                key={mode}
                                                className="flex items-center gap-2"
                                            >
                                                <input
                                                    type="radio"
                                                    name="mode"
                                                    value={mode}
                                                    defaultChecked={
                                                        defaults.mode === mode
                                                    }
                                                />
                                                {mode}
                                            </label>
                                        ),
                                    )}
                                </fieldset>
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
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
                                    className="mt-4 border border-ink bg-ink px-4 py-2 text-sm font-semibold text-sheet hover:bg-ledger disabled:cursor-not-allowed disabled:border-rule-strong disabled:bg-rule disabled:text-ink-soft"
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

            <h2 className="mb-3 text-lg font-semibold">Last 10 runs</h2>
            {runs.length === 0 ? (
                <p className="border border-dashed border-rule-strong bg-sheet px-4 py-8 text-sm text-ink-soft">
                    No runs yet. Start one above or run php artisan
                    workload:run.
                </p>
            ) : (
                <Sheet caption="Last 10 workload runs, newest first, with completions reconciled against true successes">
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
                                Completed
                            </th>
                            <th scope="col" className={thNum}>
                                True successes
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

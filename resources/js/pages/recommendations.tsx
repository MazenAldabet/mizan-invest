import { Head, Link, useForm, usePage } from "@inertiajs/react";
import { Activity, ChartNoAxesCombined, History, Sparkles } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";

type Metrics = Record<string, string | number>;
type Result = {
    score: string;
    metrics: Metrics;
    components: Record<string, { score: string; weight: number }>;
    stop_distance: string;
    max_allocation: string;
    horizon: number;
};
type Signal = {
    id: number;
    security_id: number;
    ticker: string;
    name: string;
    price: string;
    score: string;
    price_date: string;
    signal_date: string;
    result: Result;
    evidence: {
        policy: string;
        eligibility_date: string;
        valuation_id: number | null;
        filing_url: string | null;
    };
    explanation: { primary_factor: string; secondary_factor: string; primary_risk: string } | null;
};
type Outcome = {
    net_return?: string;
    max_drawdown?: string;
    exit_reason?: string;
    entry_date?: string;
    mark_date?: string;
};
type HistoryItem = {
    id: number;
    ticker: string;
    signal_date: string;
    score: string;
    status: string | null;
    result: Outcome | null;
};
type WatchCandidate = {
    security_id: number;
    ticker: string;
    name: string;
    price: string;
    price_date: string;
    score: string | null;
    risk: string | null;
    reasons: string[];
};
type Coverage = {
    eligible: number;
    freshPrices: number;
    affordable: number;
    evaluated: number;
    qualified: number;
};
type Backtest = {
    status: string;
    result: {
        signals: number;
        completed: number;
        win_rate: string | null;
        mean_net_return: string | null;
        through: string;
        max_share_price_usd?: string;
        trades: {
            id: number;
            ticker: string;
            signal_date: string;
            result: Outcome & { status: string };
        }[];
    } | null;
};
const labels: Record<string, string> = {
    momentum20: "20-session momentum",
    momentum60: "60-session momentum",
    trend60: "60-session trend",
    stability: "Price stability",
    value: "Margin of safety",
    operating_margin: "Operating margin",
    fcf_margin: "Free cash flow margin",
    balance_sheet: "Balance sheet strength",
    model_uncertainty: "Model uncertainty",
    drawdown: "Drawdown",
    volatility: "Volatility",
    liquidity: "Liquidity",
};
const percent = (v: string | number | null | undefined) =>
    v == null ? "—" : `${(Number(v) * 100).toFixed(1)}%`;
const money = (v: string | number) =>
    Number(v).toLocaleString("en-US", { style: "currency", currency: "USD" });
const score = (v: string | number) => Number(v).toFixed(1);
const day = () => new Date().toISOString().slice(0, 10);

function SignalCard({ signal, canExplain }: { signal: Signal; canExplain: boolean }) {
    const explanation = useForm({});
    const { result, evidence } = signal;
    return (
        <Card>
            <CardHeader className="pb-3">
                <div className="flex justify-between gap-4">
                    <div>
                        <Link
                            href={`/stocks/${signal.security_id}`}
                            className="text-xl font-semibold hover:underline"
                        >
                            {signal.ticker}
                        </Link>
                        <p className="text-sm text-muted-foreground">{signal.name}</p>
                    </div>
                    <div className="text-right">
                        <div className="text-2xl font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">
                            {score(signal.score)}
                            <span className="text-sm text-muted-foreground"> / 100</span>
                        </div>
                        <p className="text-xs text-muted-foreground">Research score</p>
                    </div>
                </div>
            </CardHeader>
            <CardContent className="space-y-4">
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 text-sm">
                    <div>
                        <p className="text-muted-foreground">Close</p>
                        <strong>{money(signal.price)}</strong>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Risk</p>
                        <strong className="capitalize">{result.metrics.risk}</strong>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Volatility</p>
                        <strong>{percent(result.metrics.volatility)}</strong>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Drawdown</p>
                        <strong>{percent(result.metrics.drawdown)}</strong>
                    </div>
                    {result.metrics.fair_value != null && (
                        <>
                            <div>
                                <p className="text-muted-foreground">Fair value</p>
                                <strong>{money(result.metrics.fair_value)}</strong>
                            </div>
                            <div>
                                <p className="text-muted-foreground">Margin of safety</p>
                                <strong>{percent(result.metrics.margin_of_safety)}</strong>
                            </div>
                        </>
                    )}
                    <div>
                        <p className="text-muted-foreground">Stop distance</p>
                        <strong>{percent(result.stop_distance)}</strong>
                    </div>
                    <div>
                        <p className="text-muted-foreground">Max. allocation</p>
                        <strong>{percent(result.max_allocation)}</strong>
                    </div>
                </div>
                <div className="rounded-lg border bg-muted/20 p-3 text-sm">
                    <p>
                        Signal based on EOD price dated {signal.price_date}. Published{" "}
                        {signal.signal_date}. Sharia policy: {evidence.policy}.
                    </p>
                    <p className="mt-1 text-muted-foreground">
                        Illustrative {result.horizon}-session holding period and risk limits. Stop
                        levels are subject to gaps and execution risk.
                    </p>
                </div>
                <details className="text-sm">
                    <summary className="cursor-pointer font-medium">
                        Score breakdown and evidence
                    </summary>
                    <div className="mt-3 space-y-2">
                        {Object.entries(result.components).map(([key, component]) => (
                            <div
                                key={key}
                                className="grid grid-cols-[1fr_5rem_4rem] items-center gap-3"
                            >
                                <span>{labels[key] ?? key}</span>
                                <div className="h-2 overflow-hidden rounded bg-muted">
                                    <div
                                        className="h-full bg-emerald-600"
                                        style={{ width: `${Number(component.score)}%` }}
                                    />
                                </div>
                                <span className="text-right tabular-nums">
                                    {score(component.score)} ({component.weight}%)
                                </span>
                            </div>
                        ))}
                        {evidence.filing_url && (
                            <a
                                className="inline-block underline text-muted-foreground"
                                href={evidence.filing_url}
                                target="_blank"
                                rel="noreferrer"
                            >
                                Source SEC filing
                            </a>
                        )}
                    </div>
                </details>
                {signal.explanation ? (
                    <div className="rounded-lg bg-muted/40 p-3 text-sm">
                        <p className="font-medium flex gap-2 items-center">
                            <Sparkles className="size-4" /> AI evidence priorities
                        </p>
                        <p className="mt-1">
                            Review {labels[signal.explanation.primary_factor]} and{" "}
                            {labels[signal.explanation.secondary_factor]}. Key risk:{" "}
                            {labels[signal.explanation.primary_risk]}.
                        </p>
                    </div>
                ) : canExplain ? (
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            explanation.post(`/recommendations/${signal.id}/explain`, {
                                preserveScroll: true,
                            })
                        }
                        disabled={explanation.processing}
                    >
                        <Sparkles /> Interpret evidence
                    </Button>
                ) : null}
            </CardContent>
        </Card>
    );
}

export default function Recommendations({
    strategy,
    policy,
    maxSharePrice,
    signals,
    watch,
    coverage,
    history,
    performance,
    backtest,
    aiEnabled,
    message,
}: {
    strategy: "short" | "long";
    policy: string | null;
    maxSharePrice: string;
    signals: Signal[];
    watch: WatchCandidate[];
    coverage: Coverage;
    history: HistoryItem[];
    performance: {
        published: number;
        completed: number;
        winRate: string | null;
        meanReturn: string | null;
    };
    backtest: Backtest | null;
    aiEnabled: boolean;
    message: string | null;
}) {
    const { canOperate } = usePage().props;
    const form = useForm({ strategy, from: day(), to: day(), through: day() });
    return (
        <>
            <Head title="Recommendations" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
                <header>
                    <h1 className="text-3xl font-semibold tracking-tight">Stock recommendations</h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        Long-only research using verified daily market data and your selected Sharia
                        policy. Closing share price below {money(maxSharePrice)}.
                    </p>
                </header>
                {message && (
                    <div className="rounded-lg border p-3 text-sm" role="status">
                        {message}
                    </div>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button asChild variant={strategy === "long" ? "default" : "outline"}>
                        <Link href="/recommendations?strategy=long">
                            <ChartNoAxesCombined /> Long-term investment
                        </Link>
                    </Button>
                    <Button asChild variant={strategy === "short" ? "default" : "outline"}>
                        <Link href="/recommendations?strategy=short">
                            <Activity /> Short-term trading
                        </Link>
                    </Button>
                </div>
                <section className="space-y-3">
                    <div className="flex justify-between items-end">
                        <div>
                            <h2 className="text-lg font-semibold">Current opportunities</h2>
                            <p className="text-sm text-muted-foreground">
                                {strategy === "long"
                                    ? "Valuation, profitability, free cash flow and balance sheet strength."
                                    : "Daily momentum, trend and stability. No intraday signal."}{" "}
                                Minimum score 65 with risk and liquidity gates.
                            </p>
                        </div>
                    </div>
                    {signals.length ? (
                        <div className="grid gap-4 lg:grid-cols-2">
                            {signals.map((signal) => (
                                <SignalCard
                                    key={signal.id}
                                    signal={signal}
                                    canExplain={Boolean(canOperate) && aiEnabled}
                                />
                            ))}
                        </div>
                    ) : (
                        <Card>
                            <CardContent className="py-12 text-center">
                                <p className="font-medium">No qualifying opportunities yet</p>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {!policy
                                        ? "Select a Sharia screening policy to begin."
                                        : coverage.eligible === 0
                                          ? "There are no current eligible stocks. Check the active policy and latest holdings disclosure."
                                          : coverage.affordable === 0
                                            ? `No eligible stock has a fresh closing price below ${money(maxSharePrice)}.`
                                            : `${coverage.affordable} affordable stocks are available for review, but none has passed all the current strategy requirements.`}
                                </p>
                                <Button asChild variant="outline" className="mt-4">
                                    <Link href="/dashboard">View research status</Link>
                                </Button>
                            </CardContent>
                        </Card>
                    )}
                </section>
                <section className="space-y-3">
                    <h2 className="text-lg font-semibold">Research shortlist</h2>
                    <p className="text-sm text-muted-foreground">
                        Sharia-eligible stocks below {money(maxSharePrice)} with fresh closing
                        prices. These candidates have not qualified for the selected strategy or are
                        awaiting current evidence.
                    </p>
                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        {[
                            ["Eligible stocks", coverage.eligible],
                            ["Fresh prices", coverage.freshPrices],
                            ["Below price limit", coverage.affordable],
                            ["Scored", coverage.evaluated],
                        ].map(([label, value]) => (
                            <Card key={label}>
                                <CardContent className="pt-5">
                                    <p className="text-sm text-muted-foreground">{label}</p>
                                    <p className="mt-1 text-2xl font-semibold tabular-nums">
                                        {value}
                                    </p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                    <Card>
                        <CardContent className="overflow-x-auto pt-4">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b text-muted-foreground">
                                    <tr>
                                        {[
                                            "Stock",
                                            "Close / date",
                                            "Score",
                                            "Risk",
                                            "Reason to wait",
                                        ].map((header) => (
                                            <th key={header} className="p-2 font-medium">
                                                {header}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {watch.map((candidate) => (
                                        <tr
                                            key={candidate.security_id}
                                            className="border-b last:border-0 align-top"
                                        >
                                            <td className="p-2">
                                                <Link
                                                    className="font-semibold hover:underline"
                                                    href={`/stocks/${candidate.security_id}`}
                                                >
                                                    {candidate.ticker}
                                                </Link>
                                                <p className="text-xs text-muted-foreground">
                                                    {candidate.name}
                                                </p>
                                            </td>
                                            <td className="p-2 whitespace-nowrap">
                                                <span className="font-medium">
                                                    {money(candidate.price)}
                                                </span>
                                                <p className="text-xs text-muted-foreground">
                                                    {candidate.price_date}
                                                </p>
                                            </td>
                                            <td className="p-2 tabular-nums">
                                                {candidate.score === null
                                                    ? "Pending"
                                                    : `${score(candidate.score)} / 100`}
                                            </td>
                                            <td className="p-2 capitalize">
                                                {candidate.risk ?? "—"}
                                            </td>
                                            <td className="p-2 text-muted-foreground max-w-sm">
                                                {candidate.reasons.join(" ")}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            {watch.length === 0 && (
                                <p className="py-8 text-center text-sm text-muted-foreground">
                                    No other affordable research candidates are available.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </section>
                <section className="space-y-3">
                    <h2 className="text-lg font-semibold flex gap-2 items-center">
                        <History className="size-5" /> Recommendation performance
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Hypothetical next-session close entry, 15 bps costs per side and
                        closing-price stop rules. Each signal is tracked independently; overlapping
                        positions may occur.
                    </p>
                    <div className="grid gap-3 sm:grid-cols-4">
                        {[
                            ["Published signals", performance.published],
                            ["Completed outcomes", performance.completed],
                            ["Win rate", percent(performance.winRate)],
                            ["Mean net return", percent(performance.meanReturn)],
                        ].map(([label, value]) => (
                            <Card key={label}>
                                <CardContent className="pt-5">
                                    <p className="text-sm text-muted-foreground">{label}</p>
                                    <p className="mt-2 text-xl font-semibold tabular-nums">
                                        {value}
                                    </p>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                    <Card>
                        <CardContent className="overflow-x-auto pt-4">
                            <table className="w-full text-left text-sm whitespace-nowrap">
                                <thead className="text-muted-foreground border-b">
                                    <tr>
                                        {[
                                            "Stock",
                                            "Published",
                                            "Status",
                                            "Net return",
                                            "Drawdown",
                                            "Exit",
                                        ].map((x) => (
                                            <th key={x} className="p-2 font-medium">
                                                {x}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody>
                                    {history.map((row) => (
                                        <tr className="border-b last:border-0" key={row.id}>
                                            <td className="p-2 font-medium">{row.ticker}</td>
                                            <td className="p-2">{row.signal_date}</td>
                                            <td className="p-2 capitalize">
                                                {row.status ?? "pending"}
                                            </td>
                                            <td className="p-2">
                                                {percent(row.result?.net_return)}
                                            </td>
                                            <td className="p-2">
                                                {percent(row.result?.max_drawdown)}
                                            </td>
                                            <td className="p-2">
                                                {row.result?.exit_reason ?? "—"}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                            {!history.length && (
                                <p className="py-8 text-center text-muted-foreground">
                                    No recommendation history yet.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </section>
                <Card>
                    <CardHeader>
                        <CardTitle>Historical backtest</CardTitle>
                        <p className="text-sm text-muted-foreground">
                            Replay the five highest published signals per day using archived
                            evidence and observations available by the evaluation date. Independent
                            trades, without a portfolio benchmark.
                        </p>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {canOperate && (
                            <form
                                className="flex flex-wrap items-end gap-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    form.transform((data) => ({ ...data, strategy }));
                                    form.post("/recommendations/backtest", {
                                        preserveScroll: true,
                                    });
                                }}
                            >
                                {(
                                    [
                                        ["from", "First signal date"],
                                        ["to", "Last signal date"],
                                        ["through", "Evaluate through"],
                                    ] as const
                                ).map(([key, label]) => (
                                    <label key={key} className="text-sm space-y-1">
                                        <span className="block">{label}</span>
                                        <input
                                            className="rounded-md border bg-background p-2"
                                            required
                                            type="date"
                                            value={form.data[key]}
                                            max={day()}
                                            onChange={(e) => form.setData(key, e.target.value)}
                                        />
                                    </label>
                                ))}
                                <Button disabled={form.processing}>Run backtest</Button>
                            </form>
                        )}
                        <p className="text-xs text-muted-foreground">
                            Select up to 31 signal dates. Historical signals start when the engine
                            records them; years of backfilled prices alone cannot establish
                            historical Sharia eligibility.
                        </p>
                        {Object.values(form.errors).map((error) => (
                            <p key={error} className="text-sm text-destructive">
                                {error}
                            </p>
                        ))}
                        {backtest && (
                            <div className="rounded-lg border p-3 text-sm space-y-2">
                                <p className="capitalize font-medium">
                                    Latest replay: {backtest.status}
                                    {backtest.result?.max_share_price_usd
                                        ? ` · Shares below ${money(backtest.result.max_share_price_usd)}`
                                        : ""}
                                </p>
                                {backtest.result && (
                                    <>
                                        <p>
                                            {backtest.result.completed} completed of{" "}
                                            {backtest.result.signals} signals · Win rate{" "}
                                            {percent(backtest.result.win_rate)} · Mean net return{" "}
                                            {percent(backtest.result.mean_net_return)}
                                        </p>
                                        <div className="max-h-64 overflow-auto">
                                            <table className="w-full text-left">
                                                <thead>
                                                    <tr>
                                                        {[
                                                            "Ticker",
                                                            "Signal date",
                                                            "Status",
                                                            "Net return",
                                                        ].map((x) => (
                                                            <th className="p-1" key={x}>
                                                                {x}
                                                            </th>
                                                        ))}
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {backtest.result.trades.map((trade) => (
                                                        <tr key={trade.id} className="border-t">
                                                            <td className="p-1">{trade.ticker}</td>
                                                            <td className="p-1">
                                                                {trade.signal_date}
                                                            </td>
                                                            <td className="p-1 capitalize">
                                                                {trade.result.status}
                                                            </td>
                                                            <td className="p-1">
                                                                {percent(trade.result.net_return)}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </>
                                )}
                                {["pending", "running"].includes(backtest.status) && (
                                    <Button variant="outline" asChild size="sm">
                                        <Link href={`/recommendations?strategy=${strategy}`}>
                                            Reload progress
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
Recommendations.layout = { breadcrumbs: [{ title: "Recommendations", href: "/recommendations" }] };

import { Head, Link, useForm } from "@inertiajs/react";
import { Ban, Plus, RefreshCw } from "lucide-react";
import { useRef, useState } from "react";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";

type Candidate = { id: number; ticker: string; close: string; date: string };
type Order = {
    id: number;
    ticker: string;
    security_id: number;
    status: "pending" | "partial" | "open" | "cancelled" | "closed";
    quantity: number;
    filled: number;
    remaining: number;
    limit: number;
    stop: number;
    target: number;
    mark: number | null;
    observed_at: string;
    closing: boolean;
    realized: number;
    unrealized: number;
};
type Account = {
    id: number;
    halted: boolean;
    epoch: number;
    cash: number;
    equity: number;
    realized: number;
    unrealized: number;
    reserved: number;
    exposure: number;
    drawdown: number;
    policy: Record<string, number>;
    orders: Order[];
    journal: {
        id: number;
        action: string;
        reason: string;
        created_at: string;
        ticker: string | null;
        fill: { side: string; units: number; price: number; fee: number } | null;
        trigger: string | null;
        equity: number;
        cash_delta: number;
        halt_reason: string | null;
    }[];
};

type Field = {
    name: string;
    label: string;
    unit?: "usd" | "ratio";
    min?: number;
    max: number;
};

const policyGroups: { title: string; help: string; fields: Field[] }[] = [
    {
        title: "Capital and exposure",
        help: "Enter the simulated cash balance. Each exposure limit must fit within the portfolio limit, and the portfolio limit must leave your cash buffer available.",
        fields: [
            { name: "capital", label: "Starting capital", unit: "usd", max: 10000000 },
            { name: "buffer", label: "Cash buffer", unit: "usd", min: 0, max: 9999000 },
            { name: "max_portfolio", label: "Portfolio exposure", unit: "usd", max: 10000000 },
            { name: "max_instrument", label: "Exposure per stock", unit: "usd", max: 10000000 },
            { name: "max_correlated", label: "Correlated exposure", unit: "usd", max: 10000000 },
            { name: "max_positions", label: "Maximum positions", max: 100 },
        ],
    },
    {
        title: "Loss limits",
        help: "Set limits in increasing order from a single trade to the maximum drawdown. Each limit must fit within your starting capital.",
        fields: [
            { name: "max_trade_loss", label: "Loss per trade", unit: "usd", max: 10000000 },
            { name: "max_daily_loss", label: "Daily loss", unit: "usd", max: 10000000 },
            { name: "max_weekly_loss", label: "Weekly loss", unit: "usd", max: 10000000 },
            { name: "max_drawdown", label: "Maximum drawdown", unit: "usd", max: 10000000 },
            { name: "max_losses", label: "Consecutive losses before cooldown", max: 100 },
            { name: "cooldown_minutes", label: "Cooldown (minutes)", min: 0, max: 10080 },
        ],
    },
    {
        title: "Order checks",
        help: "Enter the minimum reward for each dollar at risk. One basis point (bp) equals 0.01%.",
        fields: [
            {
                name: "min_reward_bps",
                label: "Minimum reward per $1 at risk",
                unit: "ratio",
                max: 10,
            },
            { name: "max_spread_bps", label: "Maximum spread (bp)", max: 10000 },
            { name: "slippage_bps", label: "Slippage (bp)", min: 0, max: 9999 },
            { name: "fee_bps", label: "Fee per side (bp)", min: 0, max: 9999 },
            { name: "min_liquidity", label: "Minimum liquidity (shares)", max: 100000000 },
            { name: "quote_ttl_seconds", label: "Maximum quote age (seconds)", max: 300 },
        ],
    },
];

const usd = new Intl.NumberFormat("en-US", { style: "currency", currency: "USD" });
const money = (cents: number) => usd.format(cents / 100);
const scale = (unit?: Field["unit"]) => (unit === "usd" ? 100 : unit === "ratio" ? 10000 : 1);

function NumberField({
    field,
    value,
    onChange,
    error,
}: {
    field: Field;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    const step = 1 / scale(field.unit);
    return (
        <label className="grid content-start gap-1.5 text-sm font-medium">
            {field.label}
            {field.unit === "usd" && " (USD)"}
            <Input
                type="number"
                inputMode={step === 1 ? "numeric" : "decimal"}
                min={field.min ?? step}
                max={field.max}
                step={step}
                required
                value={value}
                onChange={(event) => onChange(event.target.value)}
                aria-invalid={!!error}
            />
            <InputError message={error} />
        </label>
    );
}

function AccountSetup() {
    const form = useForm<Record<string, string>>({});
    return (
        <form
            className="space-y-5"
            onSubmit={(event) => {
                event.preventDefault();
                form.transform((data) =>
                    Object.fromEntries(
                        policyGroups.flatMap((group) =>
                            group.fields.map((field) => [
                                field.name,
                                Math.round(Number(data[field.name]) * scale(field.unit)),
                            ]),
                        ),
                    ),
                );
                form.post("/trading/account");
            }}
        >
            {policyGroups.map((group) => (
                <Card key={group.title}>
                    <CardHeader>
                        <CardTitle>{group.title}</CardTitle>
                        <CardDescription>{group.help}</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {group.fields.map((field) => (
                            <NumberField
                                key={field.name}
                                field={field}
                                value={form.data[field.name] ?? ""}
                                onChange={(value) => form.setData(field.name, value)}
                                error={form.errors[field.name]}
                            />
                        ))}
                    </CardContent>
                </Card>
            ))}
            {form.hasErrors && (
                <p role="alert" className="text-sm text-destructive">
                    {Object.values(form.errors).join(" ")}
                </p>
            )}
            <Button disabled={form.processing}>Create paper account</Button>
        </form>
    );
}

type Action = "buy" | "mark" | "close" | "amend";
const actions = {
    buy: {
        label: "Simulate buy",
        description: "Choose a screened stock. The ask and buy limit must be below $50 per share.",
    },
    amend: {
        label: "Amend order",
        description:
            "Change the limit and protective prices for an unfilled order. The simulator checks the new terms before applying them.",
    },
    mark: {
        label: "Update quote",
        description:
            "The simulator will check pending fills, stop loss and take profit against this quote.",
    },
    close: {
        label: "Close position",
        description: "Use this quote to simulate an exit for the shares held.",
    },
};

function QuoteForm({
    action,
    order,
    candidates,
    epoch,
    onDone,
}: {
    action: Action;
    order?: Order;
    candidates: Candidate[];
    epoch: number;
    onDone: () => void;
}) {
    const form = useForm({
        security_id: "",
        quantity: "",
        limit: order ? String(order.limit / 100) : "",
        stop: order ? String(order.stop / 100) : "",
        target: order ? String(order.target / 100) : "",
        bid: "",
        ask: "",
        liquidity: "",
        observed_at: "",
        session_open: false,
        news_clear: false,
    });
    const request = useRef<{ id: string; payload: string } | null>(null);
    const selected = candidates.find((candidate) => candidate.id === Number(form.data.security_id));
    const entry = action === "buy";
    const fields = [
        ...(entry ? ([{ name: "quantity", label: "Shares", max: 1000000 }] as const) : []),
        ...(entry || action === "amend"
            ? ([
                  { name: "limit", label: "Buy limit", unit: "usd", max: 49.99 },
                  { name: "stop", label: "Stop loss", unit: "usd", max: 49.99 },
                  { name: "target", label: "Take profit", unit: "usd", max: 10000000 },
              ] as const)
            : []),
        { name: "bid", label: "Bid", unit: "usd", max: entry ? 49.99 : 10000000 },
        { name: "ask", label: "Ask", unit: "usd", max: entry ? 49.99 : 10000000 },
        { name: "liquidity", label: "Available shares", max: 100000000 },
    ] as const;

    function submit() {
        const observed = new Date(form.data.observed_at);
        if (!Number.isFinite(observed.getTime())) {
            form.setError("observed_at", "Enter a valid local time for the quote.");
            return;
        }
        const payload = {
            epoch,
            ...(entry ? { security_id: Number(form.data.security_id) } : {}),
            ...Object.fromEntries(
                fields.map((field) => [
                    field.name,
                    Math.round(
                        Number(form.data[field.name]) *
                            scale("unit" in field ? field.unit : undefined),
                    ),
                ]),
            ),
            observed_at: observed.toISOString(),
            session_open: form.data.session_open,
            news_clear: form.data.news_clear,
        };
        const fingerprint = JSON.stringify(payload);
        if (request.current?.payload !== fingerprint) {
            request.current = { id: crypto.randomUUID(), payload: fingerprint };
        }
        const request_id = request.current.id;
        form.transform(() => ({ ...payload, request_id }));
        const url = entry ? "/trading/orders" : `/trading/orders/${order?.id}/${action}`;
        form.post(url, { preserveScroll: true, onSuccess: onDone });
    }

    return (
        <form
            className="space-y-4"
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
        >
            {entry && (
                <label className="grid gap-1.5 text-sm font-medium">
                    Stock
                    <select
                        required
                        className="h-10 rounded-md border bg-background px-2"
                        value={form.data.security_id}
                        onChange={(event) => form.setData("security_id", event.target.value)}
                    >
                        <option value="">Select a stock</option>
                        {candidates.map((candidate) => (
                            <option key={candidate.id} value={candidate.id}>
                                {candidate.ticker} · {usd.format(Number(candidate.close))} ·{" "}
                                {candidate.date}
                            </option>
                        ))}
                    </select>
                    {selected && (
                        <span className="font-normal text-muted-foreground">
                            Research close on {selected.date} · {usd.format(Number(selected.close))}
                        </span>
                    )}
                    <InputError message={form.errors.security_id} />
                </label>
            )}
            <div className="grid gap-3 sm:grid-cols-2">
                {fields.map((field) => (
                    <NumberField
                        key={field.name}
                        field={field}
                        value={form.data[field.name]}
                        onChange={(value) => form.setData(field.name, value)}
                        error={form.errors[field.name]}
                    />
                ))}
            </div>
            <label className="grid gap-1.5 text-sm font-medium">
                Quote time (local time)
                <Input
                    type="datetime-local"
                    required
                    step="1"
                    value={form.data.observed_at}
                    onChange={(event) => form.setData("observed_at", event.target.value)}
                />
                <InputError message={form.errors.observed_at} />
            </label>
            <Button
                type="button"
                variant="outline"
                size="sm"
                onClick={() => {
                    const now = new Date();
                    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
                    form.setData("observed_at", local.toISOString().slice(0, 19));
                }}
            >
                Use current time
            </Button>
            <div className="grid gap-2 text-sm">
                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={form.data.session_open}
                        onChange={(event) => form.setData("session_open", event.target.checked)}
                    />
                    Regular trading session is open
                </label>
                <label className="flex items-center gap-2">
                    <input
                        type="checkbox"
                        checked={form.data.news_clear}
                        onChange={(event) => form.setData("news_clear", event.target.checked)}
                    />
                    No restricted news event
                </label>
            </div>
            {form.hasErrors && (
                <p role="alert" className="text-sm text-destructive">
                    {Object.values(form.errors).join(" ")}
                </p>
            )}
            <DialogFooter>
                <Button disabled={form.processing}>{actions[action].label}</Button>
            </DialogFooter>
        </form>
    );
}

function QuoteDialog({
    action,
    order,
    candidates = [],
    epoch,
}: {
    action: Action;
    order?: Order;
    candidates?: Candidate[];
    epoch: number;
}) {
    const [open, setOpen] = useState(false);
    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    variant={action === "buy" ? "default" : "outline"}
                    disabled={action === "buy" && !candidates.length}
                    size={action === "buy" ? "default" : "sm"}
                >
                    {action === "buy" && <Plus />}
                    {action === "mark" && <RefreshCw />}
                    {actions[action].label}
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>
                        {actions[action].label}
                        {order && ` · ${order.ticker}`}
                    </DialogTitle>
                    <DialogDescription>
                        Enter a hypothetical quote for this simulation.{" "}
                        {actions[action].description}
                    </DialogDescription>
                </DialogHeader>
                <QuoteForm
                    action={action}
                    order={order}
                    candidates={candidates}
                    epoch={epoch}
                    onDone={() => setOpen(false)}
                />
            </DialogContent>
        </Dialog>
    );
}

function Control({ url, epoch, stop = false }: { url: string; epoch: number; stop?: boolean }) {
    const form = useForm({});
    const requestId = useRef<string | null>(null);
    return (
        <div>
            <Button
                type="button"
                variant={stop ? "destructive" : "outline"}
                size={stop ? "default" : "sm"}
                disabled={form.processing}
                onClick={() => {
                    requestId.current ??= crypto.randomUUID();
                    form.transform(() => ({ request_id: requestId.current, epoch }));
                    form.post(url, { preserveScroll: true });
                }}
            >
                {stop ? (
                    <>
                        <Ban /> Stop entries
                    </>
                ) : (
                    "Cancel remainder"
                )}
            </Button>
            {form.hasErrors && (
                <p role="alert" className="mt-2 text-sm text-destructive">
                    {Object.values(form.errors).join(" ")}
                </p>
            )}
        </div>
    );
}

function Overview({ account, candidates }: { account: Account; candidates: Candidate[] }) {
    const metrics = [
        ["Equity", account.equity],
        ["Cash", account.cash],
        ["Reserved cash", account.reserved],
        ["Exposure", account.exposure],
        ["Realized P&L", account.realized],
        ["Unrealized P&L", account.unrealized],
        ["Drawdown", account.drawdown],
    ] as const;
    const active = account.orders.filter((order) =>
        ["pending", "partial", "open"].includes(order.status),
    );
    return (
        <>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 className="font-semibold">
                        Paper account #{account.id} · {account.halted ? "Halted" : "Active"}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {account.halted
                            ? "New entries are halted. You can still update quotes and close positions."
                            : "Stopping entries cancels pending buys and keeps open positions in place."}
                    </p>
                </div>
                {!account.halted && <Control stop url="/trading/stop" epoch={account.epoch} />}
            </div>
            <Card>
                <CardContent className="grid grid-cols-2 gap-5 sm:grid-cols-4">
                    {metrics.map(([label, value]) => (
                        <div key={label}>
                            <p className="text-sm text-muted-foreground">{label}</p>
                            <p className="mt-1 text-lg font-semibold tabular-nums">
                                {money(value)}
                            </p>
                        </div>
                    ))}
                </CardContent>
            </Card>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h2 className="text-lg font-semibold">Positions and pending orders</h2>
                {!account.halted && (
                    <QuoteDialog action="buy" candidates={candidates} epoch={account.epoch} />
                )}
            </div>
            {!account.halted && !candidates.length && (
                <p className="text-sm text-muted-foreground">
                    No eligible stocks have a fresh closing price below $50. Check the{" "}
                    <Link href="/screener" className="underline">
                        Halal screener
                    </Link>
                    .
                </p>
            )}
            {active.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No open positions or pending orders.
                </p>
            )}
            <div className="grid gap-4 lg:grid-cols-2">
                {active.map((order) => (
                    <Card key={order.id}>
                        <CardHeader>
                            <CardTitle className="flex justify-between gap-2">
                                <Link
                                    href={`/stocks/${order.security_id}`}
                                    className="hover:underline"
                                >
                                    {order.ticker}
                                </Link>
                                <span className="text-sm font-medium capitalize">
                                    {order.status}
                                </span>
                            </CardTitle>
                            <CardDescription>
                                Order #{order.id} · {order.quantity} shares requested ·{" "}
                                {order.filled} held · {order.remaining} pending
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <dl className="grid grid-cols-2 gap-3 text-sm sm:grid-cols-3">
                                {[
                                    ["Buy limit", order.limit],
                                    ["Stop loss", order.stop],
                                    ["Take profit", order.target],
                                    ["Mark", order.mark],
                                    ["Realized P&L", order.realized],
                                    ["Unrealized P&L", order.unrealized],
                                ].map(([label, value]) => (
                                    <div key={label}>
                                        <dt className="text-muted-foreground">{label}</dt>
                                        <dd className="font-medium tabular-nums">
                                            {typeof value === "number" ? money(value) : "—"}
                                        </dd>
                                    </div>
                                ))}
                            </dl>
                            <p className="text-xs text-muted-foreground">
                                Scenario quote {new Date(order.observed_at).toLocaleString()}
                                {order.closing && " · Exit in progress"}
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {order.status === "pending" && !account.halted && (
                                    <QuoteDialog
                                        action="amend"
                                        order={order}
                                        epoch={account.epoch}
                                    />
                                )}
                                <QuoteDialog action="mark" order={order} epoch={account.epoch} />
                                {order.filled > 0 && (
                                    <QuoteDialog
                                        action="close"
                                        order={order}
                                        epoch={account.epoch}
                                    />
                                )}
                                {order.remaining > 0 && (
                                    <Control
                                        url={`/trading/orders/${order.id}/cancel`}
                                        epoch={account.epoch}
                                    />
                                )}
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
            <Card>
                <CardContent>
                    <details>
                        <summary className="cursor-pointer font-semibold">
                            Account risk limits
                        </summary>
                        {policyGroups.map((group) => (
                            <div key={group.title} className="mt-4 space-y-2">
                                <h3 className="font-medium">{group.title}</h3>
                                <dl className="grid gap-2 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                    {group.fields.map((field) => (
                                        <div key={field.name}>
                                            <dt className="text-muted-foreground">{field.label}</dt>
                                            <dd className="font-medium tabular-nums">
                                                {field.unit === "usd"
                                                    ? money(account.policy[field.name])
                                                    : account.policy[field.name] /
                                                      scale(field.unit)}
                                            </dd>
                                        </div>
                                    ))}
                                </dl>
                            </div>
                        ))}
                    </details>
                </CardContent>
            </Card>
            <Card>
                <CardHeader>
                    <CardTitle>Trade journal</CardTitle>
                </CardHeader>
                <CardContent className="space-y-3">
                    {account.journal.length === 0 && (
                        <p className="text-sm text-muted-foreground">No recorded actions.</p>
                    )}
                    {account.journal.map((event) => (
                        <div
                            key={event.id}
                            className="border-b pb-3 text-sm last:border-none last:pb-0"
                        >
                            <div className="flex flex-wrap justify-between gap-2">
                                <p className="font-medium capitalize">
                                    {event.ticker && `${event.ticker} · `}
                                    {event.action.replaceAll("_", " ")}
                                </p>
                                <time className="text-muted-foreground">{event.created_at}</time>
                            </div>
                            <p className="mt-1 text-muted-foreground">{event.reason}</p>
                            {event.fill && event.fill.units > 0 && (
                                <p className="mt-1 tabular-nums">
                                    {event.fill.side === "buy" ? "Bought" : "Sold"}{" "}
                                    {event.fill.units} shares at {money(event.fill.price)} · Fee{" "}
                                    {money(event.fill.fee)}
                                    {event.trigger && ` · ${event.trigger}`}
                                </p>
                            )}
                            <p className="mt-1 text-xs text-muted-foreground">
                                Cash change {money(event.cash_delta)} · Equity {money(event.equity)}
                            </p>
                            {event.halt_reason && (
                                <p className="text-destructive">{event.halt_reason}</p>
                            )}
                        </div>
                    ))}
                </CardContent>
            </Card>
        </>
    );
}

export default function Trading({
    account,
    candidates,
    message,
}: {
    account: Account | null;
    candidates: Candidate[];
    message: string | null;
}) {
    return (
        <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
            <Head title="Paper trading" />
            <header>
                <h1 className="text-3xl font-semibold tracking-tight">Paper trading</h1>
                <p className="mt-2 text-sm text-muted-foreground">
                    Local simulation with hypothetical quotes. Orders and balances use simulated
                    cash.
                </p>
            </header>
            {message && (
                <p role="status" className="rounded-lg border bg-muted/30 p-3 text-sm">
                    {message}
                </p>
            )}
            {account ? <Overview account={account} candidates={candidates} /> : <AccountSetup />}
        </div>
    );
}

Trading.layout = { breadcrumbs: [{ title: "Paper trading", href: "/trading" }] };

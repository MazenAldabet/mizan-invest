import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ChartNoAxesCombined,
    Database,
    ShieldCheck,
    ShieldQuestion,
} from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { dashboard, screener, stock } from '@/routes';
import { run as runResearch } from '@/routes/data';

type Summary = {
    candidates: number;
    eligible: number;
    priceObservations: number;
    financialObservations: number;
    sourcedCandidates: number;
    snapshot: {
        source: string;
        asOf: string;
        sourceRows: number;
        excludedRows: number;
    } | null;
    sync: { dataset: string; status: string; total: number | string }[];
    policy: string | null;
    externalPolicy: boolean;
};

type Opportunity = {
    id: number;
    ticker: string;
    name: string;
    price: string;
    priceDate: string;
    fairValue: string;
    asOf: string;
    margin: string;
    method: string;
    peerCount: number | null;
};

const currency = (value: string) =>
    Number(value).toLocaleString('en-US', {
        style: 'currency',
        currency: 'USD',
    });

export default function Dashboard({
    summary,
    opportunities,
    maxSharePrice,
    message,
}: {
    summary: Summary;
    opportunities: Opportunity[];
    maxSharePrice: string;
    message: string | null;
}) {
    const { canOperate } = usePage().props;
    const refresh = useForm({});

    const metrics = [
        {
            label: 'Sourced Halal candidates',
            value: summary.sourcedCandidates,
            icon: Database,
        },
        {
            label: 'Sharia-eligible stocks',
            value: summary.eligible,
            icon: ShieldCheck,
        },
        {
            label: 'Price observations',
            value: summary.priceObservations,
            icon: ChartNoAxesCombined,
        },
        {
            label: 'Reported financial facts',
            value: summary.financialObservations,
            icon: Database,
        },
    ];

    return (
        <>
            <Head title="Overview" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
                <Card className="border-emerald-600/30">
                    <CardContent className="flex flex-wrap items-center justify-between gap-3 pt-5">
                        <div>
                            <p className="font-semibold">Stock recommendations</p>
                            <p className="text-sm text-muted-foreground">
                                Short-term signals, long-term investment scores and tracked performance.
                            </p>
                        </div>
                        <Button asChild>
                            <Link href="/recommendations">
                                View recommendations <ArrowRight />
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                            US equities · End-of-day research
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                            Research overview
                        </h1>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canOperate && (
                            <Button
                                disabled={refresh.processing}
                                onClick={() => refresh.post(runResearch().url)}
                            >
                                Refresh research
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href={screener()}>
                                Open screener <ArrowRight />
                            </Link>
                        </Button>
                    </div>
                </div>
                {message && (
                    <p
                        role="status"
                        className="rounded-lg border bg-muted/40 p-3 text-sm"
                    >
                        {message}
                    </p>
                )}
                <Card>
                    <CardHeader>
                        <CardTitle>
                            Potentially undervalued Halal stocks
                        </CardTitle>
                        <p className="text-sm text-muted-foreground">
                            {summary.externalPolicy
                                ? 'Current SPUS-screened stocks'
                                : 'Reviewed Sharia-eligible stocks'}{' '}
                            with a closing share price below {currency(maxSharePrice)}
                            and at least a 15% margin of safety.
                        </p>
                    </CardHeader>
                    <CardContent>
                        {opportunities.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-8 text-center">
                                <p className="font-medium">
                                    No qualified opportunities available yet
                                </p>
                                <p className="mt-2 text-sm text-muted-foreground">
                                    {summary.externalPolicy
                                        ? 'Results appear after a fresh SPUS holdings refresh and sufficient financial data for valuation.'
                                        : 'Results appear after the eligibility review and a supported valuation calculation complete.'}
                                </p>
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b text-muted-foreground">
                                        <tr>
                                            {[
                                                'Stock',
                                                'Current price',
                                                'Estimated fair value',
                                                'Margin of safety',
                                                'Valuation basis',
                                            ].map((label) => (
                                                <th
                                                    key={label}
                                                    className="p-3 font-medium"
                                                >
                                                    {label}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {opportunities.map((item) => (
                                            <tr
                                                key={item.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="p-3">
                                                    <Link
                                                        className="font-semibold text-emerald-700 hover:underline dark:text-emerald-400"
                                                        href={stock({
                                                            security: item.id,
                                                        })}
                                                    >
                                                        {item.ticker}
                                                    </Link>
                                                    <p className="text-xs text-muted-foreground">
                                                        {item.name}
                                                    </p>
                                                </td>
                                                <td className="p-3 tabular-nums">
                                                    {currency(item.price)}
                                                    <p className="text-xs text-muted-foreground">
                                                        {item.priceDate}
                                                    </p>
                                                </td>
                                                <td className="p-3 font-medium tabular-nums">
                                                    {currency(item.fairValue)}
                                                </td>
                                                <td className="p-3 font-semibold text-emerald-700 dark:text-emerald-400">
                                                    {(
                                                        Number(item.margin) *
                                                        100
                                                    ).toFixed(1)}
                                                    %
                                                </td>
                                                <td className="p-3 text-muted-foreground">
                                                    {item.method === 'fcff-v1'
                                                        ? 'FCFF scenario'
                                                        : `Annual P/E · ${item.peerCount} peers`}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {metrics.map(({ label, value, icon: Icon }) => (
                        <Card key={label}>
                            <CardHeader>
                                <CardTitle className="flex items-center justify-between text-sm font-medium text-muted-foreground">
                                    {label}
                                    <Icon className="size-4" />
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="text-4xl font-semibold tabular-nums">
                                {value.toLocaleString()}
                            </CardContent>
                        </Card>
                    ))}
                </div>
                <Card>
                    <CardHeader>
                        <CardTitle>Data pipeline</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 text-sm text-muted-foreground">
                        {summary.snapshot ? (
                            <p>
                                {summary.snapshot.source} holding snapshot dated{' '}
                                {summary.snapshot.asOf} ·{' '}
                                {summary.snapshot.sourceRows} disclosed rows ·{' '}
                                {summary.snapshot.excludedRows} excluded.
                            </p>
                        ) : (
                            <p>Awaiting a sourced holdings snapshot.</p>
                        )}
                        {summary.sync.length > 0 ? (
                            <div className="grid gap-3 sm:grid-cols-3">
                                {summary.sync.map((item) => (
                                    <div
                                        key={item.dataset + item.status}
                                        className="rounded-lg border p-3"
                                    >
                                        <p className="capitalize">
                                            {item.dataset} · {item.status}
                                        </p>
                                        <p className="mt-1 text-xl font-semibold text-foreground">
                                            {Number(
                                                item.total,
                                            ).toLocaleString()}
                                        </p>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p>No refresh jobs have reported results.</p>
                        )}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <ShieldQuestion className="size-5 text-emerald-700 dark:text-emerald-400" />{' '}
                            Sharia eligibility
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm leading-6 text-muted-foreground">
                        <p>
                            {summary.externalPolicy
                                ? 'Selected external policy: current SPUS holdings. Each displayed stock is supported by the dated fund disclosure; Mizan has not independently certified it.'
                                : summary.policy
                                  ? `Selected policy: ${summary.policy}. Only current, reviewed passes under an approved policy enter discovery.`
                                  : 'An approved screening policy has not been selected. Investment discovery remains empty until a policy is selected and evidence is available.'}
                        </p>
                        <p>
                            SEC filings support the financial evidence. Tiingo
                            provides daily market observations as data is
                            imported.
                        </p>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
};

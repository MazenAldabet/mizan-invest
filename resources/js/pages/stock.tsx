import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, ShieldCheck } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { screener } from '@/routes';

type StatementLine = {
    code: string;
    label: string;
    unit: string;
    value: string | null;
    source_tag: string | null;
};

type Statement = {
    form: string;
    period_end: string;
    filed_date: string;
    accession: string;
    source_url: string;
    lines: StatementLine[];
};

type Price = {
    close: string;
    session_date: string;
    provider: string;
    source_url: string;
};

type Security = {
    id: number;
    ticker: string;
    name: string;
    exchange: string;
    policy: string;
    evaluated_at: string;
    expires_at: string;
};

type Valuation = {
    method: string;
    asOf: string;
    inputs: Record<string, unknown>;
    sources: { url: string; reference: string }[];
    result: {
        fair_value: string;
        enterprise_value: string;
        equity_value: string;
        discounted_terminal_value?: string;
        peer_median_pe?: string;
        peer_count?: number;
    };
};

function formatValue(value: string | null): string {
    if (value === null) return 'Unavailable';
    return new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 }).format(
        Number(value),
    );
}

function StatementTable({
    title,
    statement,
}: {
    title: string;
    statement: Statement | null;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>{title}</CardTitle>
                {statement && (
                    <p className="text-sm text-muted-foreground">
                        {statement.form} · Period ended {statement.period_end} ·
                        Filed {statement.filed_date}
                    </p>
                )}
            </CardHeader>
            <CardContent>
                {!statement ? (
                    <p className="text-sm text-muted-foreground">
                        A dated filing is not available yet.
                    </p>
                ) : (
                    <>
                        <div className="mb-4 text-sm">
                            <a
                                className="text-emerald-700 underline dark:text-emerald-400"
                                target="_blank"
                                rel="noreferrer"
                                href={statement.source_url}
                            >
                                SEC accession {statement.accession}
                            </a>
                        </div>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b bg-muted/50 text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 font-medium">
                                            Metric
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Reported value
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            Unit
                                        </th>
                                        <th className="px-3 py-2 font-medium">
                                            SEC concept
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {statement.lines.map((line) => (
                                        <tr
                                            key={line.code}
                                            className="border-b last:border-0"
                                        >
                                            <td className="px-3 py-3">
                                                {line.label}
                                            </td>
                                            <td className="px-3 py-3 text-right font-medium tabular-nums">
                                                {formatValue(line.value)}
                                            </td>
                                            <td className="px-3 py-3 text-muted-foreground">
                                                {line.unit}
                                            </td>
                                            <td
                                                className="max-w-56 truncate px-3 py-3 text-xs text-muted-foreground"
                                                title={
                                                    line.source_tag ?? undefined
                                                }
                                            >
                                                {line.source_tag ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </>
                )}
            </CardContent>
        </Card>
    );
}

export default function StockPage({
    stock,
    price,
    annual,
    quarterly,
    valuation,
    eligibilityEvidence,
}: {
    stock: Security;
    price: Price | null;
    annual: Statement | null;
    quarterly: Statement | null;
    valuation: Valuation | null;
    eligibilityEvidence: {
        source: string;
        source_url: string;
        certificate_url: string;
        as_of: string;
    } | null;
}) {
    return (
        <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
            <Head title={stock.ticker} />
            <Link
                href={screener()}
                className="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground"
            >
                <ArrowLeft className="size-4" /> All eligible stocks
            </Link>
            <div className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                        <ShieldCheck className="mr-1 inline size-4" />
                        {eligibilityEvidence
                            ? 'External screening: SPUS'
                            : `Reviewed under ${stock.policy}`}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        {stock.ticker} · {stock.name}
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {stock.exchange} ·{' '}
                        {eligibilityEvidence
                            ? 'Evidence expiry'
                            : 'Review expiry'}{' '}
                        {new Date(stock.expires_at).toLocaleDateString()}
                    </p>
                </div>
                {price && (
                    <div className="text-right">
                        <p className="text-3xl font-semibold tabular-nums">
                            ${formatValue(price.close)}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            USD close · {price.session_date} · {price.provider}
                        </p>
                    </div>
                )}
            </div>
            {eligibilityEvidence && (
                <Card>
                    <CardHeader>
                        <CardTitle>Sharia screening evidence</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm text-muted-foreground">
                        <p>
                            Source: {eligibilityEvidence.source} · Holding date{' '}
                            {eligibilityEvidence.as_of}. Eligibility is based on
                            the external fund disclosure.
                        </p>
                        <p>
                            <a
                                href={eligibilityEvidence.source_url}
                                target="_blank"
                                rel="noreferrer"
                                className="text-emerald-700 underline dark:text-emerald-400"
                            >
                                Issuer holdings and screening
                            </a>{' '}
                            ·{' '}
                            <a
                                href={eligibilityEvidence.certificate_url}
                                target="_blank"
                                rel="noreferrer"
                                className="text-emerald-700 underline dark:text-emerald-400"
                            >
                                Fund accreditation
                            </a>
                        </p>
                    </CardContent>
                </Card>
            )}
            {valuation && (
                <Card>
                    <CardHeader>
                        <CardTitle>
                            {valuation.method === 'fcff-v1'
                                ? 'FCFF valuation scenario'
                                : 'Relative annual P/E valuation'}
                        </CardTitle>
                        <p className="text-sm text-muted-foreground">
                            Method {valuation.method} · Inputs dated{' '}
                            {valuation.asOf}
                        </p>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div>
                            <p className="text-sm text-muted-foreground">
                                Estimated value per share (USD)
                            </p>
                            <p className="text-3xl font-semibold tabular-nums">
                                {formatValue(valuation.result.fair_value)}
                            </p>
                        </div>
                        {valuation.method === 'fcff-v1' ? (
                            <div className="grid gap-2 sm:grid-cols-3">
                                {Object.entries(valuation.inputs).map(
                                    ([label, value]) => (
                                        <div
                                            key={label}
                                            className="rounded-lg border p-3 text-sm"
                                        >
                                            <p className="text-muted-foreground capitalize">
                                                {label.replaceAll('_', ' ')}
                                            </p>
                                            <p className="mt-1 font-medium tabular-nums">
                                                {Array.isArray(value)
                                                    ? value
                                                          .map((item) =>
                                                              formatValue(
                                                                  String(item),
                                                              ),
                                                          )
                                                          .join(' / ')
                                                    : label === 'wacc' ||
                                                        label ===
                                                            'terminal_growth'
                                                      ? String(value)
                                                      : formatValue(
                                                            String(value),
                                                        )}
                                            </p>
                                        </div>
                                    ),
                                )}
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Based on {valuation.result.peer_count} other
                                eligible companies in the same SEC industry,
                                using positive reported annual EPS and matching
                                daily close dates. Peer median P/E:{' '}
                                {formatValue(
                                    valuation.result.peer_median_pe ?? null,
                                )}
                                .
                            </p>
                        )}
                        <div className="text-sm">
                            <p className="mb-2 font-medium">
                                Assumption sources
                            </p>
                            {valuation.sources.map((source, index) => (
                                <a
                                    key={index}
                                    className="block text-emerald-700 underline dark:text-emerald-400"
                                    href={source.url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    {source.reference}
                                </a>
                            ))}
                        </div>
                    </CardContent>
                </Card>
            )}
            <StatementTable
                title="Latest annual financial evidence"
                statement={annual}
            />
            <StatementTable
                title="Latest standalone quarterly evidence"
                statement={quarterly}
            />
        </div>
    );
}

StockPage.layout = {
    breadcrumbs: [{ title: 'Halal stock screener', href: screener() }],
};

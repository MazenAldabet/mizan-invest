import { Head, Link, useForm, router } from '@inertiajs/react';
import { Download, RefreshCw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { index, refresh, snapshot as snapshotRoute } from '@/routes/data';

type Candidate = {
    ticker: string;
    name: string | null;
    match_status: string;
    prices_status: string | null;
    prices_at: string | null;
    financials_status: string | null;
    financials_at: string | null;
};

type Page = {
    data: Candidate[];
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};
type Snapshot = {
    asOf: string;
    source: string;
    sourceRows: number;
    excludedRows: number;
};
type SourceStatus = {
    status: string;
    last_attempt_at: string | null;
    last_success_at: string | null;
    error: string | null;
};

export default function DataOperations({
    snapshot,
    candidates,
    sourceStatus,
    defaultLimit,
    message,
}: {
    snapshot: Snapshot | null;
    candidates: Page;
    sourceStatus: SourceStatus | null;
    defaultLimit: number;
    message: string | null;
}) {
    const form = useForm({ limit: defaultLimit });
    const importForm = useForm({});

    return (
        <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
            <Head title="Data operations" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">
                        Data operations
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        SPUS candidate evidence, SEC filings and Tiingo price
                        collection.
                    </p>
                </div>
                <Button variant="outline" onClick={() => router.reload()}>
                    <RefreshCw /> Refresh status
                </Button>
            </div>
            {message && (
                <p
                    role="status"
                    className="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                >
                    {message}
                </p>
            )}
            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Sharia-screened reference list</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            {snapshot
                                ? `${snapshot.source} snapshot ${snapshot.asOf} · ${snapshot.sourceRows} source rows · ${snapshot.excludedRows} excluded`
                                : 'Import the latest publicly disclosed SPUS holdings.'}
                        </p>
                        {sourceStatus && (
                            <p className="text-sm">
                                Last import:{' '}
                                <span className="font-medium capitalize">
                                    {sourceStatus.status}
                                </span>
                                {sourceStatus.error && (
                                    <span className="block text-destructive">
                                        {sourceStatus.error}
                                    </span>
                                )}
                            </p>
                        )}
                        <Button
                            disabled={
                                importForm.processing ||
                                sourceStatus?.status === 'running'
                            }
                            onClick={() => importForm.post(snapshotRoute().url)}
                        >
                            <Download /> Import holdings
                        </Button>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Financial data refresh</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            className="space-y-4"
                            onSubmit={(event) => {
                                event.preventDefault();
                                form.post(refresh().url);
                            }}
                        >
                            <p className="text-sm text-muted-foreground">
                                Collect SEC statements and Tiingo end-of-day
                                observations. Start with a small cohort.
                            </p>
                            <div className="flex items-center gap-2">
                                <Input
                                    type="number"
                                    min={1}
                                    max={400}
                                    aria-label="Candidate count"
                                    value={form.data.limit}
                                    onChange={(event) =>
                                        form.setData(
                                            'limit',
                                            Number(event.target.value),
                                        )
                                    }
                                />
                                <Button
                                    disabled={form.processing || !snapshot}
                                    type="submit"
                                >
                                    Queue refresh
                                </Button>
                            </div>
                            {form.errors.limit && (
                                <p className="text-sm text-destructive">
                                    {form.errors.limit}
                                </p>
                            )}
                        </form>
                    </CardContent>
                </Card>
            </div>
            <Card>
                <CardHeader>
                    <CardTitle>
                        Candidate data coverage ({candidates.total})
                    </CardTitle>
                    <p className="text-sm text-muted-foreground">
                        These source records await independent Sharia
                        eligibility review. They appear in this owner-only
                        operations screen.
                    </p>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                {[
                                    'Ticker',
                                    'Company',
                                    'Identity',
                                    'Prices',
                                    'Financials',
                                ].map((title) => (
                                    <th
                                        key={title}
                                        className="px-3 py-3 font-medium"
                                    >
                                        {title}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {candidates.data.map((candidate) => (
                                <tr key={candidate.ticker} className="border-b">
                                    <td className="px-3 py-3 font-semibold">
                                        {candidate.ticker}
                                    </td>
                                    <td className="px-3 py-3">
                                        {candidate.name ?? 'Unresolved'}
                                    </td>
                                    <td className="px-3 py-3 capitalize">
                                        {candidate.match_status.replaceAll(
                                            '_',
                                            ' ',
                                        )}
                                    </td>
                                    <td className="px-3 py-3 capitalize">
                                        {candidate.prices_status ?? 'Pending'}
                                    </td>
                                    <td className="px-3 py-3 capitalize">
                                        {candidate.financials_status ??
                                            'Pending'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {candidates.data.length === 0 && (
                        <p className="py-8 text-center text-sm text-muted-foreground">
                            No candidate snapshot imported.
                        </p>
                    )}
                    <div className="mt-4 flex justify-end gap-2">
                        {candidates.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={candidates.prev_page_url}>
                                    Previous
                                </Link>
                            </Button>
                        )}
                        {candidates.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={candidates.next_page_url}>
                                    Next
                                </Link>
                            </Button>
                        )}
                    </div>
                </CardContent>
            </Card>
        </div>
    );
}
DataOperations.layout = {
    breadcrumbs: [{ title: 'Data operations', href: index() }],
};

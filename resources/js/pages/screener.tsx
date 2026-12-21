import { Head, Link, router } from '@inertiajs/react';
import { Search, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { screener, stock as stockRoute } from '@/routes';

type Stock = {
    id: number;
    ticker: string;
    name: string;
    exchange: string;
    evaluated_at: string;
    expires_at: string;
};

type Page = {
    data: Stock[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function Screener({
    stocks,
    search,
    policy,
    externalPolicy,
}: {
    stocks: Page;
    search: string;
    policy: string | null;
    externalPolicy: boolean;
}) {
    const [query, setQuery] = useState(search);
    return (
        <>
            <Head title="Halal stock screener" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
                <div>
                    <p className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                        Verified eligibility required
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                        Halal stock screener
                    </h1>
                    <p className="mt-3 text-sm text-muted-foreground">
                        {externalPolicy
                            ? 'External screening source: current SPUS holdings.'
                            : policy
                              ? `Selected policy: ${policy}`
                              : 'Awaiting selection and approval of the Sharia screening policy.'}
                    </p>
                </div>
                <form
                    className="flex max-w-md items-center gap-2"
                    onSubmit={(event) => {
                        event.preventDefault();
                        router.get(
                            screener().url,
                            { q: query },
                            { preserveState: true },
                        );
                    }}
                >
                    <Input
                        aria-label="Search company or ticker"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Company or ticker"
                    />
                    <Button type="submit">
                        <Search /> Search
                    </Button>
                </form>
                <Card className="overflow-hidden">
                    <CardContent className="p-0">
                        {stocks.data.length === 0 ? (
                            <div className="flex min-h-64 flex-col items-center justify-center gap-3 px-6 text-center">
                                <ShieldCheck className="size-10 text-emerald-700 dark:text-emerald-400" />
                                <h2 className="text-lg font-semibold">
                                    No eligible stocks found
                                </h2>
                                <p className="max-w-md text-sm leading-6 text-muted-foreground">
                                    {externalPolicy
                                        ? 'A fresh SPUS holdings disclosure and matched stock identity are required.'
                                        : 'Stocks require a current, approved Sharia assessment with qualified review.'}
                                </p>
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full text-left text-sm">
                                    <thead className="border-b bg-muted/60 text-muted-foreground">
                                        <tr>
                                            {[
                                                'Ticker',
                                                'Company',
                                                'Exchange',
                                                'Sharia status',
                                                'Review expiry',
                                            ].map((label) => (
                                                <th
                                                    key={label}
                                                    scope="col"
                                                    className="px-5 py-3 font-medium"
                                                >
                                                    {label}
                                                </th>
                                            ))}
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {stocks.data.map((stock) => (
                                            <tr
                                                key={stock.id}
                                                className="border-b last:border-0"
                                            >
                                                <td className="px-5 py-4 font-semibold">
                                                    <Link
                                                        className="hover:underline"
                                                        href={stockRoute({
                                                            security: stock.id,
                                                        })}
                                                    >
                                                        {stock.ticker}
                                                    </Link>
                                                </td>
                                                <td className="px-5 py-4">
                                                    {stock.name}
                                                </td>
                                                <td className="px-5 py-4">
                                                    {stock.exchange}
                                                </td>
                                                <td className="px-5 py-4 font-medium text-emerald-700 dark:text-emerald-400">
                                                    {externalPolicy
                                                        ? 'SPUS screened'
                                                        : 'Eligible'}
                                                </td>
                                                <td className="px-5 py-4 tabular-nums">
                                                    {new Date(
                                                        stock.expires_at,
                                                    ).toLocaleDateString()}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        )}
                    </CardContent>
                </Card>
                <div className="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground">
                    <span>
                        {stocks.total} eligible stocks · Page{' '}
                        {stocks.current_page} of {stocks.last_page}
                    </span>
                    <div className="flex gap-2">
                        {stocks.prev_page_url && (
                            <Button asChild variant="outline">
                                <Link href={stocks.prev_page_url}>
                                    Previous
                                </Link>
                            </Button>
                        )}
                        {stocks.next_page_url && (
                            <Button asChild variant="outline">
                                <Link href={stocks.next_page_url}>Next</Link>
                            </Button>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

Screener.layout = {
    breadcrumbs: [{ title: 'Halal stock screener', href: screener() }],
};

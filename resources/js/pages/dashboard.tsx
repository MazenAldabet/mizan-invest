import { Head, Link } from '@inertiajs/react';
import {
    ArrowRight,
    ChartNoAxesCombined,
    Database,
    ShieldCheck,
    ShieldQuestion,
} from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { dashboard, screener } from '@/routes';

type Summary = {
    candidates: number;
    eligible: number;
    priceObservations: number;
    policy: string | null;
};

export default function Dashboard({ summary }: { summary: Summary }) {
    const metrics = [
        {
            label: 'Referenced candidates',
            value: summary.candidates,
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
    ];

    return (
        <>
            <Head title="Overview" />
            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 sm:p-8">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="text-sm font-medium text-emerald-700 dark:text-emerald-400">
                            US equities · End-of-day research
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold tracking-tight">
                            Research overview
                        </h1>
                    </div>
                    <Button asChild>
                        <Link href={screener()}>
                            Open screener <ArrowRight />
                        </Link>
                    </Button>
                </div>
                <div className="grid gap-4 md:grid-cols-3">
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
                        <CardTitle className="flex items-center gap-2">
                            <ShieldQuestion className="size-5 text-emerald-700 dark:text-emerald-400" />{' '}
                            Sharia eligibility
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm leading-6 text-muted-foreground">
                        <p>
                            {summary.policy
                                ? `Selected policy: ${summary.policy}. Only current, reviewed passes under an approved policy enter discovery.`
                                : 'An approved screening policy has not been selected. Investment discovery remains empty until a qualified review is recorded.'}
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

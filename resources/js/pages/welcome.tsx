import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BookOpenCheck,
    ChartNoAxesCombined,
    ShieldCheck,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';

export default function Welcome() {
    const { auth, canRegister } = usePage().props;
    return (
        <main className="min-h-screen bg-[#f5f5ef] text-[#22332c]">
            <Head title="Halal equity research" />
            <header className="mx-auto flex max-w-6xl items-center justify-between px-6 py-7">
                <div className="flex items-center gap-3 font-semibold">
                    <div className="rounded-lg bg-[#174c3b] p-2 text-white">
                        <ChartNoAxesCombined className="size-5" />
                    </div>
                    Investment Intelligence
                </div>
                <Button asChild variant="outline">
                    <Link href={auth.user ? dashboard() : login()}>
                        {auth.user ? 'Open workspace' : 'Sign in'}
                    </Link>
                </Button>
            </header>
            <section className="mx-auto grid max-w-6xl gap-12 px-6 pt-20 pb-20 lg:grid-cols-[1.1fr_0.9fr] lg:items-center">
                <div>
                    <div className="mb-7 flex items-center gap-2 text-sm font-medium text-[#276349]">
                        <ShieldCheck className="size-5" /> Sharia-eligible US
                        equities
                    </div>
                    <h1 className="max-w-2xl text-5xl leading-[1.08] font-semibold tracking-tight sm:text-6xl">
                        Invest with conviction and clarity.
                    </h1>
                    <p className="mt-6 max-w-xl text-lg leading-8 text-[#596b61]">
                        Research long-term investment opportunities through
                        transparent financial analysis and evidence-based Sharia
                        screening.
                    </p>
                    <Button
                        asChild
                        size="lg"
                        className="mt-8 bg-[#174c3b] text-white hover:bg-[#253e33]"
                    >
                        <Link
                            href={
                                auth.user
                                    ? dashboard()
                                    : canRegister
                                      ? register()
                                      : login()
                            }
                        >
                            Enter your research workspace <ArrowRight />
                        </Link>
                    </Button>
                </div>
                <div className="rounded-3xl border border-[#dce2d8] bg-white/70 p-7 shadow-xl shadow-green-950/5 sm:p-10">
                    <h2 className="mb-5 text-xl font-semibold">
                        Research workflow
                    </h2>
                    <div className="divide-y divide-[#e0e5df]">
                        {[
                            {
                                icon: ShieldCheck,
                                label: 'Eligibility',
                                text: 'Verify the business activity and financial ratios against an approved Sharia policy.',
                            },
                            {
                                icon: BookOpenCheck,
                                label: 'Fundamentals',
                                text: 'Trace financial statements to SEC filings and market observations.',
                            },
                            {
                                icon: ChartNoAxesCombined,
                                label: 'Valuation',
                                text: 'Review assumptions and deterministic calculations as research becomes available.',
                            },
                        ].map(({ icon: Icon, label, text }) => (
                            <div key={label} className="flex gap-4 py-5">
                                <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-[#e6eee5] text-[#245841]">
                                    <Icon className="size-5" />
                                </div>
                                <div>
                                    <h3 className="font-semibold">{label}</h3>
                                    <p className="mt-1 text-sm leading-6 text-[#596b61]">
                                        {text}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </section>
        </main>
    );
}

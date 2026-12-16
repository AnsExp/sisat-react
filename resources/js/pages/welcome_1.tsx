import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, CalendarX, ClipboardCheck, Stethoscope } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Proposal 5 — "Editorial": a large headline on the left and the hero image
 * in a rounded frame on the right, with three floating labels of what the
 * system covers.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);
    const entry = isLoggedIn ? dashboard() : login();
    const entryLabel = isLoggedIn ? 'Ir al dashboard' : 'Iniciar sesión';

    return (
        <>
            <Head title="Bienvenido" />

            <div className="flex min-h-dvh flex-col bg-background text-foreground">
                <header className="mx-auto flex h-20 w-full max-w-6xl items-center justify-between px-6">
                    <div className="flex items-center gap-2.5">
                        <AppLogoIcon width={32} />
                        <span className="font-semibold tracking-tight">
                            {name}
                        </span>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={entry}>{entryLabel}</Link>
                    </Button>
                </header>

                <main className="mx-auto grid w-full max-w-6xl flex-1 items-center gap-12 px-6 py-10 lg:grid-cols-2">
                    <div className="flex flex-col gap-6">
                        <span className="text-sm font-semibold text-primary">
                            Salud y seguridad ocupacional
                        </span>
                        <h1 className="text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                            Cuidamos a quienes hacen su empresa.
                        </h1>
                        <p className="max-w-md text-lg text-pretty text-muted-foreground">
                            Evaluaciones médicas, ausentismo y cumplimiento del
                            SISAT, en un solo lugar.
                        </p>
                        <Button asChild size="lg" className="w-fit px-6">
                            <Link href={entry}>
                                {entryLabel}
                                <ArrowRight />
                            </Link>
                        </Button>
                    </div>

                    <div className="relative hidden lg:block">
                        <div className="aspect-[4/5] overflow-hidden rounded-[2rem] shadow-2xl">
                            <img
                                src="/images/hero.jpg"
                                alt=""
                                aria-hidden
                                className="size-full object-cover object-[22%_40%]"
                            />
                        </div>
                        {[
                            { icon: Stethoscope, label: 'Evaluaciones FEMO', className: 'top-10 -left-10' },
                            { icon: CalendarX, label: 'Ausentismo', className: 'top-1/2 -right-8' },
                            { icon: ClipboardCheck, label: 'Cumplimiento SISAT', className: 'bottom-12 -left-6' },
                        ].map(({ icon: Icon, label, className }) => (
                            <div
                                key={label}
                                className={`absolute flex items-center gap-2.5 rounded-2xl border bg-card/90 px-4 py-3 text-sm font-medium shadow-lg backdrop-blur-md ${className}`}
                            >
                                <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <Icon className="size-4" />
                                </span>
                                {label}
                            </div>
                        ))}
                    </div>
                </main>

                <footer className="mx-auto w-full max-w-6xl px-6 py-6 text-xs text-muted-foreground">
                    Acceso exclusivo para usuarios autorizados · ©{' '}
                    {new Date().getFullYear()} {name}
                </footer>
            </div>
        </>
    );
}

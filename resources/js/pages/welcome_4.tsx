import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, ShieldCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Proposal 3 — "Dark side panel": a deep navy panel with the brand and the
 * way in, next to the hero image tinted with the brand colour.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Bienvenido" />

            <div className="grid min-h-dvh bg-slate-950 text-white lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <div className="relative flex flex-col justify-between overflow-hidden px-8 py-10 sm:px-14">
                    <div
                        aria-hidden
                        className="pointer-events-none absolute -top-32 -left-32 size-96 rounded-full bg-primary/30 blur-3xl"
                    />

                    <img
                        src="/logo-white.svg"
                        alt=""
                        aria-hidden
                        width={44}
                        className="relative"
                    />

                    <div className="relative flex max-w-sm flex-col gap-6 py-16">
                        <span className="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-white/80">
                            <ShieldCheck className="size-3.5" />
                            Salud y seguridad ocupacional
                        </span>
                        <h1 className="text-4xl font-semibold tracking-tight text-balance">
                            {name}
                        </h1>
                        <p className="text-white/65">
                            {isLoggedIn
                                ? `Hola, ${auth.user.name.split(' ')[0]}. Su sesión sigue abierta.`
                                : 'Ingrese con su usuario para continuar.'}
                        </p>
                        <Button asChild size="lg" className="w-fit px-6">
                            <Link href={isLoggedIn ? dashboard() : login()}>
                                {isLoggedIn ? 'Ir al dashboard' : 'Iniciar sesión'}
                                <ArrowRight />
                            </Link>
                        </Button>
                    </div>

                    <p className="relative text-xs text-white/45">
                        Acceso exclusivo para usuarios autorizados · ©{' '}
                        {new Date().getFullYear()} {name}
                    </p>
                </div>

                <div className="relative isolate hidden overflow-hidden lg:block">
                    <img
                        src="/images/hero.jpg"
                        alt=""
                        aria-hidden
                        className="absolute inset-0 -z-20 size-full object-cover object-[20%_30%]"
                    />
                    <div className="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950 via-slate-950/20 to-primary/20" />
                </div>
            </div>
        </>
    );
}

import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Proposal 2 — "Centered": the hero image, blurred and tinted with the
 * brand colour, behind a centred logo, name and button.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Bienvenido" />

            <div className="relative isolate flex min-h-dvh flex-col overflow-hidden bg-slate-950 text-white">
                <img
                    src="/images/hero.jpg"
                    alt=""
                    aria-hidden
                    className="absolute inset-0 -z-30 size-full scale-110 object-cover blur-sm"
                />
                <div className="absolute inset-0 -z-20 bg-slate-950/70" />
                <div className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_center,_var(--color-primary)_0%,_transparent_60%)] opacity-40" />

                <main className="flex flex-1 flex-col items-center justify-center gap-8 px-6 text-center">
                    <div className="flex size-24 items-center justify-center rounded-3xl border border-white/15 bg-white/10 shadow-xl backdrop-blur-md">
                        <img src="/logo-white.svg" alt="" aria-hidden width={56} />
                    </div>
                    <div className="flex flex-col gap-3">
                        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">
                            {name}
                        </h1>
                        <p className="text-lg text-white/70">
                            Salud y seguridad ocupacional
                        </p>
                    </div>
                    <Button
                        asChild
                        size="lg"
                        className="h-12 rounded-full bg-white px-8 text-slate-950 hover:bg-white/90"
                    >
                        <Link href={isLoggedIn ? dashboard() : login()}>
                            {isLoggedIn ? 'Ir al dashboard' : 'Iniciar sesión'}
                            <ArrowRight />
                        </Link>
                    </Button>
                </main>

                <footer className="px-6 py-6 text-center text-xs text-white/50">
                    Acceso exclusivo para usuarios autorizados · ©{' '}
                    {new Date().getFullYear()} {name}
                </footer>
            </div>
        </>
    );
}

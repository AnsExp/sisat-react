import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Proposal 1 — "Glass card": the hero image fills the screen and a frosted
 * card on the right holds the brand and the way in.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Bienvenido" />

            <div className="relative isolate flex min-h-dvh items-center justify-center overflow-hidden bg-slate-950 p-6 lg:justify-end lg:p-16">
                <img
                    src="/images/hero.jpg"
                    alt=""
                    aria-hidden
                    className="absolute inset-0 -z-20 size-full object-cover object-[25%_30%]"
                />
                <div className="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950/10 via-slate-950/30 to-slate-950/80" />

                <div className="w-full max-w-md rounded-3xl border border-white/15 bg-white/10 p-10 text-white shadow-2xl backdrop-blur-xl">
                    <img src="/logo-white.svg" alt="" aria-hidden width={52} />
                    <h1 className="mt-8 text-3xl font-semibold tracking-tight">
                        {name}
                    </h1>
                    <p className="mt-2 text-white/75">
                        Salud y seguridad ocupacional.
                    </p>
                    <Button
                        asChild
                        size="lg"
                        className="mt-8 w-full bg-white text-slate-950 hover:bg-white/90"
                    >
                        <Link href={isLoggedIn ? dashboard() : login()}>
                            {isLoggedIn ? 'Ir al dashboard' : 'Iniciar sesión'}
                            <ArrowRight />
                        </Link>
                    </Button>
                    <p className="mt-8 text-xs text-white/55">
                        Acceso exclusivo para usuarios autorizados · ©{' '}
                        {new Date().getFullYear()}
                    </p>
                </div>
            </div>
        </>
    );
}

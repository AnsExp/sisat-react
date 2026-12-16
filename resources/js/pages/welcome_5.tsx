import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Proposal 4 — "Card": a centred card on a soft dotted background, with the
 * hero image as its cover and the logo overlapping it.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Bienvenido" />

            <div className="flex min-h-dvh flex-col items-center justify-center gap-6 bg-muted/60 bg-[radial-gradient(var(--color-border)_1px,transparent_1px)] [background-size:20px_20px] p-6 text-foreground">
                <div className="w-full max-w-md overflow-hidden rounded-3xl border bg-card shadow-xl">
                    <div className="relative h-44">
                        <img
                            src="/images/hero.jpg"
                            alt=""
                            aria-hidden
                            className="size-full object-cover object-[20%_35%]"
                        />
                        <div className="absolute inset-0 bg-gradient-to-t from-card via-card/10 to-transparent" />
                    </div>

                    <div className="relative flex flex-col items-center gap-6 px-10 pb-10 text-center">
                        <div className="-mt-12 flex size-20 items-center justify-center rounded-2xl border bg-card shadow-md">
                            <AppLogoIcon width={44} />
                        </div>
                        <div className="flex flex-col gap-2">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {name}
                            </h1>
                            <p className="text-sm text-muted-foreground">
                                Salud y seguridad ocupacional
                            </p>
                        </div>
                        <Button asChild size="lg" className="w-full">
                            <Link href={isLoggedIn ? dashboard() : login()}>
                                {isLoggedIn ? 'Ir al dashboard' : 'Iniciar sesión'}
                                <ArrowRight />
                            </Link>
                        </Button>
                    </div>
                </div>

                <p className="text-xs text-muted-foreground">
                    Acceso exclusivo para usuarios autorizados · ©{' '}
                    {new Date().getFullYear()} {name}
                </p>
            </div>
        </>
    );
}

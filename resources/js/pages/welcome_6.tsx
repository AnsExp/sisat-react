import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

/**
 * Entry page of the system: its users already know it, so it only shows
 * the brand and the way in (login or, with a session, the dashboard).
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    return (
        <>
            <Head title="Bienvenido" />

            <div className="grid min-h-dvh bg-background text-foreground lg:grid-cols-2">
                <div className="relative isolate hidden overflow-hidden bg-slate-950 lg:block">
                    <img
                        src="/images/hero.jpg"
                        alt=""
                        aria-hidden
                        className="absolute inset-0 -z-20 size-full object-cover object-[20%_30%]"
                    />
                    <div className="absolute inset-0 -z-10 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-slate-950/10" />
                    <p className="absolute right-10 bottom-10 left-10 max-w-md text-2xl font-medium tracking-tight text-balance text-white">
                        Salud y seguridad ocupacional
                    </p>
                </div>

                <div className="flex flex-col px-8 py-8 sm:px-12">
                    <div className="flex flex-1 flex-col justify-center">
                        <div className="mx-auto flex w-full max-w-sm flex-col gap-8">
                            <AppLogoIcon width={56} />
                            <div className="flex flex-col gap-2">
                                <h1 className="text-3xl font-semibold tracking-tight">
                                    {name}
                                </h1>
                                <p className="text-muted-foreground">
                                    {isLoggedIn
                                        ? `Hola, ${auth.user.name.split(' ')[0]}. Su sesión sigue abierta.`
                                        : 'Ingrese con su usuario para continuar.'}
                                </p>
                            </div>
                            <Button asChild size="lg" className="w-full">
                                <Link href={isLoggedIn ? dashboard() : login()}>
                                    {isLoggedIn
                                        ? 'Ir al dashboard'
                                        : 'Iniciar sesión'}
                                    <ArrowRight />
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <footer className="mx-auto flex w-full max-w-sm flex-col gap-1 text-xs text-muted-foreground">
                        <span>Acceso exclusivo para usuarios autorizados.</span>
                        <span>
                            © {new Date().getFullYear()} {name}
                        </span>
                    </footer>
                </div>
            </div>
        </>
    );
}

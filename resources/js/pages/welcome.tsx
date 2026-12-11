import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ClipboardCheck,
    LayoutDashboard,
    LogIn,
    ShieldCheck,
    Stethoscope,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard, login } from '@/routes';

type Feature = {
    icon: LucideIcon;
    title: string;
    description: string;
};

const features: Feature[] = [
    {
        icon: ClipboardCheck,
        title: 'Gestión SISAT',
        description:
            'Planificación, análisis de la información, comunicación y capacitación, con el avance de cada actividad.',
    },
    {
        icon: Stethoscope,
        title: 'Evaluaciones médicas',
        description:
            'Formulario FEMO con los datos del trabajador y sus signos vitales precargados.',
    },
    {
        icon: Users,
        title: 'Trabajadores',
        description:
            'Nómina por área y puesto de trabajo, con su información profesional y médica.',
    },
    {
        icon: ShieldCheck,
        title: 'Evidencias',
        description:
            'Documentos de respaldo asociados a cada registro, listos para auditorías.',
    },
];

/**
 * Public landing page: what the system covers and the way in, to the login
 * or, with a session, to the dashboard.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);

    const entryButton = isLoggedIn ? (
        <Button asChild>
            <Link href={dashboard()}>
                <LayoutDashboard />
                Ir al dashboard
            </Link>
        </Button>
    ) : (
        <Button asChild>
            <Link href={login()}>
                <LogIn />
                Iniciar sesión
            </Link>
        </Button>
    );

    return (
        <>
            <Head title="Bienvenido" />

            <div className="flex min-h-dvh flex-col bg-background text-foreground">
                <header className="border-b">
                    <div className="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-6">
                        <div className="flex items-center gap-2">
                            <div className="flex size-8 items-center justify-center rounded-md bg-primary text-primary-foreground">
                                <AppLogoIcon className="size-5 fill-current" />
                            </div>
                            <span className="font-semibold">{name}</span>
                        </div>
                        {entryButton}
                    </div>
                </header>

                <main className="flex-1">
                    <section className="mx-auto flex w-full max-w-6xl flex-col gap-6 px-6 py-20 lg:py-28">
                        <span className="w-fit rounded-full border px-3 py-1 text-xs font-medium text-muted-foreground">
                            Seguridad y salud en el trabajo
                        </span>
                        <h1 className="max-w-3xl text-4xl font-semibold tracking-tight text-balance lg:text-5xl">
                            La gestión de la salud ocupacional de sus empresas,
                            en un solo lugar.
                        </h1>
                        <p className="max-w-2xl text-lg text-pretty text-muted-foreground">
                            Controle el cumplimiento del SISAT, las evaluaciones
                            médicas y la información de sus trabajadores, con la
                            evidencia de cada actividad siempre disponible.
                        </p>
                        <div>
                            <Button asChild size="lg">
                                <Link href={isLoggedIn ? dashboard() : login()}>
                                    {isLoggedIn
                                        ? 'Continuar al dashboard'
                                        : 'Ingresar al sistema'}
                                    <ArrowRight />
                                </Link>
                            </Button>
                        </div>
                    </section>

                    <section className="border-t bg-muted/40">
                        <div className="mx-auto grid w-full max-w-6xl gap-4 px-6 py-16 sm:grid-cols-2 lg:grid-cols-4">
                            {features.map(
                                ({ icon: Icon, title, description }) => (
                                    <Card key={title} className="gap-0">
                                        <CardContent className="flex flex-col gap-3">
                                            <div className="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                                <Icon className="size-5" />
                                            </div>
                                            <h2 className="font-medium">
                                                {title}
                                            </h2>
                                            <p className="text-sm text-muted-foreground">
                                                {description}
                                            </p>
                                        </CardContent>
                                    </Card>
                                ),
                            )}
                        </div>
                    </section>
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-2 px-6 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <span>
                            © {new Date().getFullYear()} {name}
                        </span>
                        <span>Acceso exclusivo para usuarios autorizados.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}

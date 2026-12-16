import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    BadgeCheck,
    CalendarX,
    ClipboardCheck,
    FileLock2,
    FolderCheck,
    LayoutDashboard,
    LockKeyhole,
    LogIn,
    ShieldAlert,
    Stethoscope,
    Upload,
    UsersRound,
    ChartColumnIncreasing,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

type Item = {
    icon: LucideIcon;
    title: string;
    description: string;
};

const modules: Item[] = [
    {
        icon: ClipboardCheck,
        title: 'Gestión SISAT',
        description:
            'Las actividades del sistema de seguridad y salud en el trabajo, con su avance, responsables y evidencias por módulo.',
    },
    {
        icon: Stethoscope,
        title: 'Evaluaciones médicas FEMO',
        description:
            'Formulario médico ocupacional, certificado de aptitud sin diagnósticos y control de las evaluaciones vencidas.',
    },
    {
        icon: CalendarX,
        title: 'Ausentismo',
        description:
            'Registro de ausencias con su causa y respaldo, días perdidos y tasa de ausentismo por causa médica.',
    },
    {
        icon: ShieldAlert,
        title: 'Matriz de riesgos',
        description:
            'Identificación y valoración de peligros por área y puesto, con su mapa de calor y versiones.',
    },
    {
        icon: UsersRound,
        title: 'Grupos vulnerables',
        description:
            'Seguimiento de embarazo, discapacidad y otras condiciones, con su vigencia y alertas de revisión.',
    },
    {
        icon: ChartColumnIncreasing,
        title: 'Indicadores',
        description:
            'Tableros por empresa con cumplimiento, accidentabilidad, ausentismo y cobertura de evaluaciones.',
    },
];

const steps: Item[] = [
    {
        icon: Upload,
        title: 'Carga de la nómina',
        description:
            'Importamos los trabajadores de cada empresa con su área, cargo y fecha de ingreso.',
    },
    {
        icon: Stethoscope,
        title: 'Evaluación y seguimiento',
        description:
            'Nuestro equipo registra evaluaciones, ausencias y actividades a medida que ocurren.',
    },
    {
        icon: FolderCheck,
        title: 'Indicadores y evidencia',
        description:
            'Cada empresa consulta su estado y descarga los respaldos cuando los necesita.',
    },
];

const safeguards: Item[] = [
    {
        icon: LockKeyhole,
        title: 'Acceso por empresa y rol',
        description:
            'Cada usuario ve solo las empresas y las funciones que tiene asignadas.',
    },
    {
        icon: FileLock2,
        title: 'Evidencia que se conserva',
        description:
            'Los documentos cargados se guardan como respaldo y nunca se borran del archivo.',
    },
    {
        icon: BadgeCheck,
        title: 'Certificados sin diagnósticos',
        description:
            'El certificado de aptitud informa la aptitud y las recomendaciones, nunca el diagnóstico.',
    },
];

function SectionHeading({
    eyebrow,
    title,
    description,
}: {
    eyebrow: string;
    title: string;
    description: string;
}) {
    return (
        <div className="flex max-w-2xl flex-col gap-3">
            <span className="text-sm font-semibold text-primary">
                {eyebrow}
            </span>
            <h2 className="text-3xl font-semibold tracking-tight text-balance">
                {title}
            </h2>
            <p className="text-pretty text-muted-foreground">{description}</p>
        </div>
    );
}

/**
 * Public landing page of the system: what it covers and how we work, with
 * the way in (login or, with a session, the dashboard). The system is not
 * sold: there is no sign-up, client users get their access from us.
 */
export default function Welcome() {
    const { auth, name } = usePage().props;
    const isLoggedIn = Boolean(auth.user);
    const entry = isLoggedIn
        ? { href: dashboard(), label: 'Ir al dashboard', icon: LayoutDashboard }
        : { href: login(), label: 'Iniciar sesión', icon: LogIn };

    return (
        <>
            <Head title="Bienvenido" />

            <div className="flex min-h-dvh flex-col bg-background text-foreground">
                {/* Hero */}
                <section className="relative isolate overflow-hidden bg-slate-950 text-white">
                    <img
                        src="/images/hero.jpg"
                        alt=""
                        aria-hidden
                        className="absolute inset-0 -z-20 size-full -scale-x-100 object-cover object-[center_30%]"
                    />
                    <div className="absolute inset-0 -z-10 bg-gradient-to-r from-slate-950 via-slate-950/85 to-slate-950/10" />
                    <div className="absolute inset-0 -z-10 bg-gradient-to-t from-slate-950/80 via-transparent to-slate-950/40" />

                    <header className="mx-auto flex h-20 w-full max-w-6xl items-center justify-between px-6">
                        <div className="flex items-center gap-2.5">
                            <img
                                src="/logo-white.svg"
                                alt=""
                                aria-hidden
                                width={32}
                            />
                            <span className="text-lg font-semibold tracking-tight">
                                {name}
                            </span>
                        </div>
                        <Button
                            asChild
                            variant="outline"
                            className="border-white/25 bg-white/10 text-white backdrop-blur-md hover:bg-white/20 hover:text-white"
                        >
                            <Link href={entry.href}>
                                <entry.icon />
                                {entry.label}
                            </Link>
                        </Button>
                    </header>

                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-7 px-6 pt-16 pb-24 lg:pt-24 lg:pb-32">
                        <h1 className="max-w-2xl text-4xl font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                            La salud de sus trabajadores, bajo control y con
                            respaldo.
                        </h1>
                        <p className="max-w-xl text-lg text-pretty text-white/75">
                            Gestionamos la vigilancia de la salud y el sistema
                            de seguridad de su empresa: evaluaciones médicas,
                            ausentismo, riesgos y cumplimiento del SISAT, con
                            la evidencia de cada actividad disponible cuando la
                            necesite.
                        </p>
                        <div className="flex flex-wrap gap-3">
                            <Button asChild size="lg">
                                <Link href={entry.href}>
                                    {isLoggedIn
                                        ? 'Continuar al dashboard'
                                        : 'Ingresar al sistema'}
                                    <ArrowRight />
                                </Link>
                            </Button>
                            <Button
                                asChild
                                size="lg"
                                variant="ghost"
                                className="text-white hover:bg-white/10 hover:text-white"
                            >
                                <a href="#modulos">Conocer los módulos</a>
                            </Button>
                        </div>

                        <dl className="mt-6 grid max-w-2xl grid-cols-1 gap-px overflow-hidden rounded-xl border border-white/10 bg-white/10 backdrop-blur-md sm:grid-cols-3">
                            {[
                                ['SISAT', 'Ministerio del Trabajo'],
                                ['FEMO', 'Formulario médico del MSP'],
                                ['Evidencia', 'Documentos de respaldo'],
                            ].map(([term, detail]) => (
                                <div
                                    key={term}
                                    className="flex flex-col bg-slate-950/40 px-5 py-4"
                                >
                                    <dt className="text-sm font-semibold">
                                        {term}
                                    </dt>
                                    <dd className="text-xs text-white/65">
                                        {detail}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </div>
                </section>

                <main className="flex-1">
                    {/* Modules */}
                    <section
                        id="modulos"
                        className="mx-auto flex w-full max-w-6xl scroll-mt-8 flex-col gap-12 px-6 py-20 lg:py-24"
                    >
                        <SectionHeading
                            eyebrow="Módulos"
                            title="Todo el programa de salud ocupacional en un solo sistema"
                            description="Cada empresa cliente tiene su propio espacio, con sus trabajadores, áreas y registros separados de los demás."
                        />
                        <div className="grid gap-px overflow-hidden rounded-2xl border bg-border sm:grid-cols-2 lg:grid-cols-3">
                            {modules.map(({ icon: Icon, title, description }) => (
                                <div
                                    key={title}
                                    className="flex flex-col gap-3 bg-card p-7"
                                >
                                    <span className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                                        <Icon className="size-5" />
                                    </span>
                                    <h3 className="font-semibold">{title}</h3>
                                    <p className="text-sm text-pretty text-muted-foreground">
                                        {description}
                                    </p>
                                </div>
                            ))}
                        </div>
                    </section>

                    {/* How we work */}
                    <section className="border-y bg-muted/40">
                        <div className="mx-auto flex w-full max-w-6xl flex-col gap-12 px-6 py-20 lg:py-24">
                            <SectionHeading
                                eyebrow="Cómo trabajamos"
                                title="Nuestro equipo carga y da seguimiento; su empresa consulta"
                                description="No necesita aprender un sistema nuevo: nosotros registramos la información y usted accede a su estado y a sus respaldos."
                            />
                            <ol className="grid gap-8 md:grid-cols-3">
                                {steps.map(
                                    ({ icon: Icon, title, description }, index) => (
                                        <li
                                            key={title}
                                            className="flex flex-col gap-3"
                                        >
                                            <div className="flex items-center gap-3">
                                                <span className="flex size-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground">
                                                    {index + 1}
                                                </span>
                                                <Icon className="size-5 text-muted-foreground" />
                                            </div>
                                            <h3 className="font-semibold">
                                                {title}
                                            </h3>
                                            <p className="text-sm text-pretty text-muted-foreground">
                                                {description}
                                            </p>
                                        </li>
                                    ),
                                )}
                            </ol>
                        </div>
                    </section>

                    {/* Safeguards */}
                    <section className="mx-auto grid w-full max-w-6xl gap-12 px-6 py-20 lg:grid-cols-[2fr_3fr] lg:py-24">
                        <SectionHeading
                            eyebrow="Confidencialidad"
                            title="Información sensible, tratada con cuidado"
                            description="La información de salud de los trabajadores exige reserva. El sistema está pensado para protegerla."
                        />
                        <div className="flex flex-col gap-6">
                            {safeguards.map(
                                ({ icon: Icon, title, description }) => (
                                    <div key={title} className="flex gap-4">
                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-primary">
                                            <Icon className="size-5" />
                                        </span>
                                        <div className="flex flex-col gap-1">
                                            <h3 className="font-semibold">
                                                {title}
                                            </h3>
                                            <p className="text-sm text-pretty text-muted-foreground">
                                                {description}
                                            </p>
                                        </div>
                                    </div>
                                ),
                            )}
                        </div>
                    </section>

                    {/* Access */}
                    <section className="mx-auto w-full max-w-6xl px-6 pb-20 lg:pb-24">
                        <div className="flex flex-col items-start gap-6 rounded-2xl bg-slate-950 px-8 py-10 text-white sm:flex-row sm:items-center sm:justify-between lg:px-12">
                            <div className="flex flex-col gap-2">
                                <h2 className="text-2xl font-semibold tracking-tight">
                                    ¿Es cliente y necesita acceso?
                                </h2>
                                <p className="max-w-xl text-pretty text-white/70">
                                    El acceso es exclusivo para usuarios
                                    autorizados. Solicite su usuario a su asesor
                                    de salud ocupacional.
                                </p>
                            </div>
                            <Button
                                asChild
                                size="lg"
                                className="bg-white text-slate-950 hover:bg-white/90"
                            >
                                <Link href={entry.href}>
                                    <entry.icon />
                                    {entry.label}
                                </Link>
                            </Button>
                        </div>
                    </section>
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex w-full max-w-6xl flex-col gap-2 px-6 py-6 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-2">
                            <AppLogoIcon width={20} />
                            <span>
                                © {new Date().getFullYear()} {name}
                            </span>
                        </div>
                        <span>Acceso exclusivo para usuarios autorizados.</span>
                    </div>
                </footer>
            </div>
        </>
    );
}

import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Building2,
    CalendarClock,
    CalendarPlus,
    ClipboardList,
    Download,
    Factory,
    Hash,
    Mail,
    MapPin,
    Pen,
    Phone,
    UserRound,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InfoController from '@/actions/App/Http/Controllers/InfoController';
import CompanyFormDialog from '@/components/companies/company-form-dialog';
import CompanyLogo from '@/components/companies/company-logo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import { useCan } from '@/hooks/use-can';
import { cn } from '@/lib/utils';
import type { Company, RiskLevel } from '@/types';
import employees from '@/routes/employees';
import sisat from '@/routes/sisat';
import workspaces from '@/routes/workspaces';
import info from '@/routes/info';

type ShowProps = {
    company: Company;
    logo_url: string | null;
    /** Without category the regulation gives no plan to the company. */
    annual_plan: { year: number; category: string | null };
};

const riskLevelColors: Record<RiskLevel, string> = {
    low: 'var(--chart-2)',
    medium: 'var(--chart-4)',
    high: 'var(--chart-1)',
};

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'long' });

function formatDate(value: string | null | undefined): string | null {
    return value ? dateFormatter.format(new Date(value)) : null;
}

function RiskBadge({
    level,
    label,
    className,
}: {
    level: RiskLevel;
    label: string;
    className?: string;
}) {
    const color = riskLevelColors[level];

    return (
        <Badge
            variant="outline"
            className={cn('gap-1.5', className)}
            style={{
                borderColor: `color-mix(in oklab, ${color} 40%, transparent)`,
                backgroundColor: `color-mix(in oklab, ${color} 12%, transparent)`,
            }}
        >
            <span
                className="size-1.5 rounded-full"
                style={{ backgroundColor: color }}
            />
            Riesgo {label.toLowerCase()}
        </Badge>
    );
}

function StatCard({
    title,
    value,
    hint,
    icon: Icon,
}: {
    title: string;
    value: number;
    hint: string;
    icon: LucideIcon;
}) {
    return (
        <Card className="gap-2">
            <CardHeader className="flex flex-row items-center justify-between">
                <CardDescription>{title}</CardDescription>
                <Icon className="size-4 text-muted-foreground" />
            </CardHeader>
            <CardContent>
                <div className="text-2xl font-semibold tabular-nums">
                    {value}
                </div>
                <p className="text-xs text-muted-foreground">{hint}</p>
            </CardContent>
        </Card>
    );
}

function DetailItem({
    icon: Icon,
    label,
    children,
}: {
    icon: LucideIcon;
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="flex gap-3">
            <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                <Icon className="size-4" />
            </div>
            <div className="min-w-0 flex-1">
                <dt className="text-xs text-muted-foreground">{label}</dt>
                <dd className="mt-0.5 text-sm font-medium break-words">
                    {children}
                </dd>
            </div>
        </div>
    );
}

function EmptyValue() {
    return (
        <span className="font-normal text-muted-foreground italic">
            Sin registrar
        </span>
    );
}

export default function Info({ company, logo_url, annual_plan }: ShowProps) {
    const can = useCan();
    const canUpdate = can('update.company-info');
    const [isEditDialogOpen, setIsEditDialogOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [{ title: company.name, href: info.show() }],
    });

    const ciiu = company.ciiu;

    return (
        <>
            <Head title={company.name} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card className="overflow-hidden py-0">
                    <div className="h-20 bg-gradient-to-r from-primary/15 via-primary/5 to-transparent" />
                    <div className="-mt-10 flex flex-col gap-4 px-6 pb-6 sm:flex-row sm:items-end sm:justify-between">
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-end">
                            <CompanyLogo
                                key={company.id}
                                name={company.name}
                                url={logo_url}
                                canUpload={canUpdate}
                            />
                            <div className="flex flex-col gap-1.5">
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {company.name}
                                </h1>
                                <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                    <span className="tabular-nums">
                                        RUC {company.ruc}
                                    </span>
                                    {ciiu && (
                                        <>
                                            <span aria-hidden>·</span>
                                            <span>CIIU {ciiu.code}</span>
                                        </>
                                    )}
                                    {ciiu?.level && ciiu.level_label && (
                                        <RiskBadge
                                            level={ciiu.level}
                                            label={ciiu.level_label}
                                        />
                                    )}
                                </div>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-2 sm:justify-end">
                            {annual_plan.category ? (
                                <Button asChild variant="outline">
                                    <a href={info.annualPlan.url()} download>
                                        <Download />
                                        Descargar plan anual {annual_plan.year}
                                    </a>
                                </Button>
                            ) : (
                                <p className="max-w-64 text-xs text-muted-foreground">
                                    Sin plan anual: la norma no asigna categoría
                                    a esta empresa por su número de empleados y
                                    su nivel de riesgo.
                                </p>
                            )}
                            {canUpdate && (
                                <CompanyFormDialog
                                    open={isEditDialogOpen}
                                    onOpenChange={setIsEditDialogOpen}
                                    company={company}
                                    form={InfoController.update.form()}
                                    title={company.name}
                                    trigger={
                                        <Button variant="outline">
                                            <Pen />
                                            Editar
                                        </Button>
                                    }
                                />
                            )}
                        </div>
                    </div>
                </Card>

                <div className="grid gap-4 sm:grid-cols-3">
                    <Link href={workspaces.index()}>
                        <StatCard
                            title="Areas de trabajo"
                            value={company.workspaces_count ?? 0}
                            hint="Sedes registradas"
                            icon={Building2}
                        />
                    </Link>
                    <Link href={employees.index()}>
                        <StatCard
                            title="Empleados"
                            value={company.employees_count ?? 0}
                            hint="Personal vinculado"
                            icon={Users}
                        />
                    </Link>
                    <Link href={sisat.show()}>
                        <StatCard
                            title="Resultados SISAT"
                            value={company.sisat_results_count ?? 0}
                            hint="Evaluaciones realizadas"
                            icon={ClipboardList}
                        />
                    </Link>
                </div>

                <div className="grid gap-4 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Información general</CardTitle>
                            <CardDescription>
                                Datos de identificación y contacto de la empresa
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="grid gap-6 sm:grid-cols-2">
                                <DetailItem icon={Hash} label="RUC">
                                    <span className="tabular-nums">
                                        {company.ruc}
                                    </span>
                                </DetailItem>
                                <DetailItem
                                    icon={Mail}
                                    label="Correo electrónico"
                                >
                                    {company.email ? (
                                        <a
                                            href={`mailto:${company.email}`}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {company.email}
                                        </a>
                                    ) : (
                                        <EmptyValue />
                                    )}
                                </DetailItem>
                                <div className="sm:col-span-2">
                                    <DetailItem icon={MapPin} label="Dirección">
                                        {company.address || <EmptyValue />}
                                    </DetailItem>
                                </div>
                            </dl>

                            <Separator className="my-6" />

                            <dl className="grid gap-6 sm:grid-cols-2">
                                <DetailItem
                                    icon={CalendarPlus}
                                    label="Fecha de registro"
                                >
                                    {formatDate(company.created_at) ?? (
                                        <EmptyValue />
                                    )}
                                </DetailItem>
                                <DetailItem
                                    icon={CalendarClock}
                                    label="Última actualización"
                                >
                                    {formatDate(company.updated_at) ?? (
                                        <EmptyValue />
                                    )}
                                </DetailItem>
                            </dl>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Actividad económica</CardTitle>
                            <CardDescription>
                                Clasificación CIIU y nivel de riesgo
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {ciiu ? (
                                <div className="flex flex-col gap-4">
                                    <div className="flex items-center gap-3">
                                        <div className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground">
                                            <Factory className="size-4" />
                                        </div>
                                        <span className="font-mono text-lg font-semibold">
                                            {ciiu.code}
                                        </span>
                                    </div>
                                    <p className="text-sm leading-relaxed text-muted-foreground">
                                        {ciiu.description}
                                    </p>
                                    {ciiu.level && ciiu.level_label && (
                                        <div
                                            className="rounded-lg border p-4"
                                            style={{
                                                borderColor: `color-mix(in oklab, ${riskLevelColors[ciiu.level]} 35%, transparent)`,
                                                backgroundColor: `color-mix(in oklab, ${riskLevelColors[ciiu.level]} 8%, transparent)`,
                                            }}
                                        >
                                            <p className="text-xs text-muted-foreground">
                                                Nivel de riesgo
                                            </p>
                                            <div className="mt-1 flex items-center gap-2">
                                                <span
                                                    className="size-2.5 rounded-full"
                                                    style={{
                                                        backgroundColor:
                                                            riskLevelColors[
                                                                ciiu.level
                                                            ],
                                                    }}
                                                />
                                                <span className="text-lg font-semibold">
                                                    {ciiu.level_label}
                                                </span>
                                            </div>
                                        </div>
                                    )}
                                </div>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    La empresa no tiene una actividad CIIU
                                    asignada.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card className="lg:col-span-3">
                        <CardHeader>
                            <CardTitle>Representante legal</CardTitle>
                            <CardDescription>
                                Persona que responde legalmente por la empresa
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {company.ceo ? (
                                <dl className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                                    <DetailItem icon={UserRound} label="Nombre">
                                        {company.ceo.full_name}
                                        <span className="block text-xs font-normal text-muted-foreground">
                                            {company.ceo.position}
                                        </span>
                                    </DetailItem>
                                    <DetailItem icon={Hash} label="Cédula">
                                        <span className="tabular-nums">
                                            {company.ceo.id_card}
                                        </span>
                                    </DetailItem>
                                    <DetailItem
                                        icon={CalendarClock}
                                        label="Fecha de nombramiento"
                                    >
                                        {(company.ceo.appointed_at &&
                                            formatDate(
                                                `${company.ceo.appointed_at}T00:00:00`,
                                            )) || <EmptyValue />}
                                    </DetailItem>
                                    <DetailItem icon={Mail} label="Correo">
                                        {company.ceo.email ?? <EmptyValue />}
                                    </DetailItem>
                                    <DetailItem icon={Phone} label="Teléfono">
                                        {company.ceo.phone ?? <EmptyValue />}
                                    </DetailItem>
                                </dl>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    No hay un representante legal registrado.
                                    {canUpdate &&
                                        ' Edita la empresa para agregarlo.'}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

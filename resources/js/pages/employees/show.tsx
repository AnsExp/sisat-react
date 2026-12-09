import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    Briefcase,
    Building2,
    Cake,
    CalendarClock,
    CalendarPlus,
    FileText,
    Hash,
    Mail,
    MapPinned,
    Phone,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Separator } from '@/components/ui/separator';
import {
    index as companiesIndex,
    show as companiesShow,
} from '@/routes/companies';
import {
    index as employeesIndex,
    show as employeesShow,
} from '@/routes/employees';
import type { Company, Employee } from '@/types';

type ShowProps = {
    company: Company;
    employee: Employee;
};

const longDateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'long' });

const shortDateFormatter = new Intl.DateTimeFormat('es', {
    dateStyle: 'medium',
});

/**
 * Formats a date. Date-only values (YYYY-MM-DD) are read as local dates so
 * they do not move a day back in time zones behind UTC.
 */
function formatDate(
    value: string | null | undefined,
    formatter: Intl.DateTimeFormat = longDateFormatter,
): string | null {
    if (!value) {
        return null;
    }

    const date = /^\d{4}-\d{2}-\d{2}$/.test(value)
        ? new Date(`${value}T00:00:00`)
        : new Date(value);

    return formatter.format(date);
}

function ageFrom(birthday: string | null): number | null {
    if (!birthday) {
        return null;
    }

    const [year, month, day] = birthday.split('-').map(Number);
    const today = new Date();
    const hasHadBirthdayThisYear =
        today.getMonth() + 1 > month ||
        (today.getMonth() + 1 === month && today.getDate() >= day);

    return today.getFullYear() - year - (hasHadBirthdayThisYear ? 0 : 1);
}

function initialsOf(employee: Employee): string {
    return `${employee.first_name.charAt(0)}${employee.last_name.charAt(0)}`.toUpperCase();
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

export default function Show({ company, employee }: ShowProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Empresas', href: companiesIndex() },
            { title: company.name, href: companiesShow(company.slug) },
            { title: 'Empleados', href: employeesIndex(company.slug) },
            {
                title: employee.full_name,
                href: employeesShow({
                    company: company.slug,
                    employee: employee.id,
                }),
            },
        ],
    });

    const age = ageFrom(employee.birthday);
    const documents = employee.documents ?? [];

    return (
        <>
            <Head title={employee.full_name} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card className="overflow-hidden py-0">
                    <div className="h-20 bg-gradient-to-r from-primary/15 via-primary/5 to-transparent" />
                    <div className="-mt-10 flex flex-col gap-4 px-6 pb-6 sm:flex-row sm:items-end">
                        <div className="flex size-20 shrink-0 items-center justify-center rounded-full border-4 border-card bg-primary text-2xl font-semibold text-primary-foreground shadow-sm">
                            {initialsOf(employee) || (
                                <UserRound className="size-8" />
                            )}
                        </div>
                        <div className="flex flex-col gap-1.5">
                            <h1 className="text-2xl font-semibold tracking-tight">
                                {employee.full_name}
                            </h1>
                            <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                <span className="tabular-nums">
                                    C.I. {employee.id_card}
                                </span>
                                {employee.position && (
                                    <>
                                        <span aria-hidden>·</span>
                                        <span>{employee.position.name}</span>
                                    </>
                                )}
                                {employee.workspace && (
                                    <Badge variant="secondary">
                                        {employee.workspace.name}
                                    </Badge>
                                )}
                            </div>
                        </div>
                    </div>
                </Card>

                <div className="grid gap-4 lg:grid-cols-3">
                    <div className="flex flex-col gap-4 lg:col-span-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Datos personales</CardTitle>
                                <CardDescription>
                                    Identificación y contacto del empleado
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-6 sm:grid-cols-2">
                                    <DetailItem icon={Hash} label="Cédula">
                                        <span className="tabular-nums">
                                            {employee.id_card}
                                        </span>
                                    </DetailItem>
                                    <DetailItem
                                        icon={Cake}
                                        label="Fecha de nacimiento"
                                    >
                                        {employee.birthday ? (
                                            <>
                                                {formatDate(employee.birthday)}
                                                {age !== null && (
                                                    <span className="font-normal text-muted-foreground">
                                                        {' '}
                                                        · {age} años
                                                    </span>
                                                )}
                                            </>
                                        ) : (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                    <DetailItem icon={UserRound} label="Género">
                                        {employee.gender_label || (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                    <DetailItem
                                        icon={Mail}
                                        label="Correo electrónico"
                                    >
                                        {employee.email ? (
                                            <a
                                                href={`mailto:${employee.email}`}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {employee.email}
                                            </a>
                                        ) : (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                    <DetailItem icon={Phone} label="Teléfono">
                                        {employee.phone ? (
                                            <a
                                                href={`tel:${employee.phone}`}
                                                className="tabular-nums underline-offset-4 hover:underline"
                                            >
                                                {employee.phone}
                                            </a>
                                        ) : (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                </dl>

                                <Separator className="my-6" />

                                <dl className="grid gap-6 sm:grid-cols-2">
                                    <DetailItem
                                        icon={CalendarPlus}
                                        label="Fecha de registro"
                                    >
                                        {formatDate(employee.created_at) ?? (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                    <DetailItem
                                        icon={CalendarClock}
                                        label="Última actualización"
                                    >
                                        {formatDate(employee.updated_at) ?? (
                                            <EmptyValue />
                                        )}
                                    </DetailItem>
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Documentos</CardTitle>
                                <CardDescription>
                                    Archivos asociados al empleado
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {documents.length === 0 ? (
                                    <div className="flex flex-col items-center gap-2 rounded-lg border border-dashed py-8 text-center">
                                        <FileText className="size-6 text-muted-foreground" />
                                        <p className="text-sm text-muted-foreground">
                                            El empleado no tiene documentos.
                                        </p>
                                    </div>
                                ) : (
                                    <ul className="divide-y rounded-lg border">
                                        {documents.map((document) => (
                                            <li
                                                key={document.id}
                                                className="flex items-center gap-3 px-4 py-3"
                                            >
                                                <FileText className="size-4 shrink-0 text-muted-foreground" />
                                                <span className="min-w-0 flex-1 truncate text-sm font-medium">
                                                    {document.filename}
                                                </span>
                                                <span className="shrink-0 text-xs text-muted-foreground">
                                                    {formatDate(
                                                        document.created_at,
                                                        shortDateFormatter,
                                                    )}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            </CardContent>
                        </Card>
                    </div>

                    <Card className="h-fit">
                        <CardHeader>
                            <CardTitle>Información laboral</CardTitle>
                            <CardDescription>
                                Empresa, área y cargo
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <dl className="flex flex-col gap-6">
                                <DetailItem icon={Building2} label="Empresa">
                                    <Link
                                        href={companiesShow(company.slug)}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {company.name}
                                    </Link>
                                </DetailItem>
                                <DetailItem
                                    icon={MapPinned}
                                    label="Área de trabajo"
                                >
                                    {employee.workspace?.name ?? <EmptyValue />}
                                </DetailItem>
                                <DetailItem icon={Briefcase} label="Cargo">
                                    {employee.position?.name ?? <EmptyValue />}
                                </DetailItem>
                            </dl>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Briefcase, MapPinned, Plus, UserRoundX, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import WorkspaceController from '@/actions/App/Http/Controllers/WorkspaceController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';
import {
    Empty,
    EmptyContent,
    EmptyDescription,
    EmptyHeader,
    EmptyMedia,
    EmptyTitle,
} from '@/components/ui/empty';
import WorkspaceCard from '@/components/workspaces/workspace-card';
import WorkspaceEmployeesChart from '@/components/workspaces/workspace-employees-chart';
import NameFormDialog from '@/components/workspaces/name-form-dialog';
import { useCan } from '@/hooks/use-can';
import { index as workspacesIndex } from '@/routes/workspaces';
import type { Company, Workspace } from '@/types';
import employees from '@/routes/employees';
import info from '@/routes/info';

type IndexProps = {
    company: Company;
    workspaces: Workspace[];
    employeesCount: number;
    unassignedEmployeesCount: number;
};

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

export default function Index({
    company,
    workspaces,
    employeesCount,
    unassignedEmployeesCount,
}: IndexProps) {
    const can = useCan();
    const canStore = can('store.workspaces');
    const [isWorkspaceDialogOpen, setIsWorkspaceDialogOpen] = useState(false);

    setLayoutProps({
        breadcrumbs: [
            { title: company.name, href: info.show() },
            { title: 'Áreas de trabajo', href: workspacesIndex() },
        ],
    });

    const positionsCount = workspaces.reduce(
        (total, workspace) => total + (workspace.positions_count ?? 0),
        0,
    );

    return (
        <>
            <Head title={`Áreas de trabajo - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title="Áreas de trabajo"
                        description={`Estructura organizacional de ${company.name}`}
                    />
                    {canStore && (
                        <NameFormDialog
                            form={WorkspaceController.store.form()}
                            open={isWorkspaceDialogOpen}
                            onOpenChange={setIsWorkspaceDialogOpen}
                            title="Nueva área de trabajo"
                            description={`Agrega un área de trabajo a ${company.name}.`}
                            label="Nombre del área"
                            placeholder="Producción"
                            trigger={
                                <Button>
                                    <Plus />
                                    Nueva área
                                </Button>
                            }
                        />
                    )}
                </div>

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        title="Áreas de trabajo"
                        value={workspaces.length}
                        hint="Registradas en la empresa"
                        icon={MapPinned}
                    />
                    <StatCard
                        title="Cargos"
                        value={positionsCount}
                        hint="Entre todas las áreas"
                        icon={Briefcase}
                    />
                    <Link href={employees.index()}>
                        <StatCard
                            title="Empleados"
                            value={employeesCount}
                            hint="Personal de la empresa"
                            icon={Users}
                        />
                    </Link>
                    <StatCard
                        title="Sin área asignada"
                        value={unassignedEmployeesCount}
                        hint="Empleados pendientes de ubicar"
                        icon={UserRoundX}
                    />
                </div>

                {workspaces.length === 0 ? (
                    <Empty className="border">
                        <EmptyHeader>
                            <EmptyMedia variant="icon">
                                <MapPinned />
                            </EmptyMedia>
                            <EmptyTitle>
                                La empresa no tiene áreas de trabajo
                            </EmptyTitle>
                            <EmptyDescription>
                                Cuando registres áreas y cargos, aquí verás su
                                estructura.
                            </EmptyDescription>
                        </EmptyHeader>
                        {canStore && (
                            <EmptyContent>
                                <Button
                                    variant="outline"

                                    onClick={() =>
                                        setIsWorkspaceDialogOpen(true)
                                    }
                                >
                                    <Plus />
                                    Crear la primera área
                                </Button>
                            </EmptyContent>
                        )}
                    </Empty>
                ) : (
                    <>
                        <WorkspaceEmployeesChart workspaces={workspaces} />

                        <div className="grid gap-4 lg:grid-cols-2">
                            {workspaces.map((workspace) => (
                                <WorkspaceCard
                                    key={workspace.id}
                                    company={company}
                                    workspace={workspace}
                                    companyEmployeesCount={employeesCount}
                                />
                            ))}
                        </div>
                    </>
                )}
            </div>
        </>
    );
}

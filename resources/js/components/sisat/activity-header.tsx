import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Building2, UserRound, UsersRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { Badge } from '@/components/ui/badge';
import {
    activity as sisatActivity,
    index as sisatIndex,
    module as sisatModule,
    show as sisatShow,
} from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';

type ActivityHeaderProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    /** Text under the title: what the activity is about. */
    description?: string;
    /** Action buttons of the activity, on the right of the header. */
    actions?: ReactNode;
};

/** Most characters of the module and the activity in the breadcrumbs. */
const BREADCRUMB_MAX_LENGTH = 30;

/**
 * Cuts the text to the given length with an ellipsis. The full module and
 * activity names stay visible in the header.
 */
function shorten(text: string, maxLength: number): string {
    if (text.length <= maxLength) {
        return text;
    }

    return `${text.slice(0, maxLength - 1).trimEnd()}…`;
}

/**
 * Header shared by every SISAT activity page: sets the page title and the
 * breadcrumbs, and shows the module, the activity, its staff and its actions.
 */
export default function ActivityHeader({
    company,
    module,
    activity,
    description,
    actions,
}: ActivityHeaderProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'SISAT', href: sisatIndex() },
            { title: company.name, href: sisatShow(company.slug) },
            {
                title: shorten(module.name, BREADCRUMB_MAX_LENGTH),
                href: sisatModule([company.slug, module.slug]),
            },
            {
                title: shorten(activity.name, BREADCRUMB_MAX_LENGTH),
                href: sisatActivity([company.slug, module.slug, activity.slug]),
            },
        ],
    });

    return (
        <>
            <Head title={`${activity.name} - ${company.name}`} />
            <header className="flex flex-col gap-4 border-b pb-4 md:flex-row md:items-start md:justify-between">
                <div className="flex min-w-0 flex-col gap-2">
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-muted-foreground">
                        <Link
                            href={sisatModule([company.slug, module.slug])}
                            className="font-medium hover:text-foreground"
                        >
                            {module.name}
                        </Link>
                        <span aria-hidden>·</span>
                        <span className="flex items-center gap-1">
                            <Building2 className="size-3.5" />
                            {company.name}
                        </span>
                    </div>

                    <h1 className="text-2xl font-semibold tracking-tight">
                        {activity.name}
                    </h1>

                    {description && (
                        <p className="max-w-3xl text-sm text-muted-foreground">
                            {description}
                        </p>
                    )}

                    {(activity.responsable_label || activity.support_label) && (
                        <div className="flex flex-wrap gap-2">
                            {activity.responsable_label && (
                                <Badge variant="secondary">
                                    <UserRound />
                                    Responsable: {activity.responsable_label}
                                </Badge>
                            )}
                            {activity.support_label && (
                                <Badge variant="outline">
                                    <UsersRound />
                                    Apoyo: {activity.support_label}
                                </Badge>
                            )}
                        </div>
                    )}
                </div>

                {actions && (
                    <div className="flex shrink-0 flex-wrap items-center gap-2">
                        {actions}
                    </div>
                )}
            </header>
        </>
    );
}

import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import {
    activity as sisatActivity,
    index as sisatIndex,
    module as sisatModule,
    show as sisatShow,
} from '@/routes/sisat';
import type { Company, SisatModule } from '@/types';
import PendingImplementation from './pending-implementation';

export type ModulePlaceholderProps = {
    company: Company;
    module: SisatModule;
};

/**
 * Page of a SISAT module that is not implemented yet: a notice with the page
 * file to implement and links to the activities of the module.
 */
export default function ModulePlaceholder({
    company,
    module,
}: ModulePlaceholderProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'SISAT', href: sisatIndex() },
            { title: company.name, href: sisatShow(company.slug) },
            {
                title: module.name,
                href: sisatModule([company.slug, module.slug]),
            },
        ],
    });

    const activities = module.activities ?? [];

    return (
        <>
            <Head title={`${module.name} - ${company.name}`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading title={module.name} description={company.name} />

                <PendingImplementation page={`sisat/modules/${module.slug}`} />

                {activities.length > 0 && (
                    <Card className="gap-0 py-0">
                        <CardContent className="px-0">
                            <p className="border-b px-5 py-3 text-sm font-medium">
                                Actividades del módulo
                            </p>
                            <ul className="divide-y">
                                {activities.map((activity) => (
                                    <li key={activity.id}>
                                        <Link
                                            href={sisatActivity([
                                                company.slug,
                                                module.slug,
                                                activity.slug,
                                            ])}
                                            className="flex items-center justify-between gap-4 px-5 py-3 text-sm hover:bg-accent"
                                        >
                                            <span>{activity.name}</span>
                                            <ChevronRight className="size-4 shrink-0 text-muted-foreground" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

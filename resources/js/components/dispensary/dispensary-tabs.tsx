import { Link } from '@inertiajs/react';
import { useCan } from '@/hooks/use-can';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import dispensary from '@/routes/dispensary';
import medicalKits from '@/routes/medical-kits';

/** Views of the dispensary panel, each with its permission. */
export const dispensaryViews = [
    {
        title: 'Atenciones',
        href: dispensary.index(),
        permission: 'read.dispensary-cares',
    },
    {
        title: 'Botiquín',
        href: medicalKits.index(),
        permission: 'read.medical-kits',
    },
];

/**
 * Links between the views of the dispensary panel. Nothing to choose for
 * who can only open one of them.
 */
export default function DispensaryTabs() {
    const can = useCan();
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const views = dispensaryViews.filter((view) => can(view.permission));

    if (views.length < 2) {
        return null;
    }

    return (
        <nav
            className="flex gap-4 border-b"
            aria-label="Vistas del dispensario"
        >
            {views.map((view) => {
                const isCurrent = isCurrentOrParentUrl(view.href);

                return (
                    <Link
                        key={toUrl(view.href)}
                        href={view.href}
                        prefetch
                        aria-current={isCurrent ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-1 pb-2 text-sm font-medium',
                            isCurrent
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {view.title}
                    </Link>
                );
            })}
        </nav>
    );
}

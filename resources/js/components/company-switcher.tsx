import { router, usePage } from '@inertiajs/react';
import { Building2, Check, ChevronsUpDown } from 'lucide-react';
import { useState } from 'react';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import currentCompanyRoutes from '@/routes/current-company';

/**
 * The company the user is working on and, for who has several, the list to
 * change it. It stays as an icon when the sidebar is collapsed.
 */
export function CompanySwitcher() {
    const { currentCompany, allowedCompanies } = usePage().props;
    const { isMobile, state } = useSidebar();
    const [open, setOpen] = useState(false);
    const [switching, setSwitching] = useState(false);

    if (!currentCompany) {
        return null;
    }

    const canSwitch = allowedCompanies.length > 1;

    const switchCompany = (slug: string) => {
        setOpen(false);

        if (slug === currentCompany.slug) {
            return;
        }

        router.put(
            currentCompanyRoutes.update(slug),
            {},
            {
                preserveScroll: true,
                onStart: () => setSwitching(true),
                onFinish: () => setSwitching(false),
            },
        );
    };

    const content = (
        <>
            <span className="flex size-8 shrink-0 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                <Building2 className="size-4" />
            </span>
            <span className="grid min-w-0 flex-1 text-left leading-tight">
                <span className="text-xs text-muted-foreground">Empresa</span>
                <span className="truncate text-sm font-medium">
                    {currentCompany.name}
                </span>
            </span>
        </>
    );

    return (
        <SidebarMenu>
            <SidebarMenuItem>
                {canSwitch ? (
                    <Popover open={open} onOpenChange={setOpen}>
                        <PopoverTrigger asChild>
                            <SidebarMenuButton
                                size="lg"
                                variant="outline"
                                disabled={switching}
                                title={currentCompany.name}
                                aria-label={`Empresa actual: ${currentCompany.name}. Cambiar de empresa`}
                            >
                                {content}
                                <ChevronsUpDown className="ml-auto text-muted-foreground" />
                            </SidebarMenuButton>
                        </PopoverTrigger>
                        <PopoverContent
                            align="start"
                            side={
                                state === 'collapsed' && !isMobile
                                    ? 'right'
                                    : 'bottom'
                            }
                            className="w-80 max-w-(--radix-popover-content-available-width) p-0"
                        >
                            <Command>
                                <CommandInput placeholder="Buscar empresa…" />
                                <CommandList>
                                    <CommandEmpty>
                                        No se encontró la empresa.
                                    </CommandEmpty>
                                    <CommandGroup>
                                        {allowedCompanies.map((company) => (
                                            <CommandItem
                                                key={company.id}
                                                value={`${company.name} ${company.slug}`}
                                                onSelect={() =>
                                                    switchCompany(company.slug)
                                                }
                                            >
                                                {company.name}
                                                {company.id ===
                                                    currentCompany.id && (
                                                    <Check
                                                        className="ml-auto text-primary"
                                                        aria-label="Empresa actual"
                                                    />
                                                )}
                                            </CommandItem>
                                        ))}
                                    </CommandGroup>
                                </CommandList>
                            </Command>
                        </PopoverContent>
                    </Popover>
                ) : (
                    <SidebarMenuButton
                        size="lg"
                        asChild
                        title={currentCompany.name}
                        className="hover:bg-transparent active:bg-transparent"
                    >
                        <div>{content}</div>
                    </SidebarMenuButton>
                )}
            </SidebarMenuItem>
        </SidebarMenu>
    );
}

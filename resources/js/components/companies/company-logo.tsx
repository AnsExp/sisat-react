import { Building2, Camera } from 'lucide-react';
import { useState } from 'react';
import CompanyLogoDialog from '@/components/companies/company-logo-dialog';
import { Button } from '@/components/ui/button';

type CompanyLogoProps = {
    name: string;
    /** URL of the uploaded logo, or null to show the initials. */
    url: string | null;
};

function initialsOf(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((word) => word[0])
        .join('')
        .toUpperCase();
}

/**
 * Logo of the company. Clicking it reveals the button that opens the
 * upload dialog.
 */
export default function CompanyLogo({ name, url }: CompanyLogoProps) {
    const [isUploadVisible, setIsUploadVisible] = useState(false);
    const [isDialogOpen, setIsDialogOpen] = useState(false);

    const handleDialogChange = (open: boolean) => {
        setIsDialogOpen(open);

        if (!open) {
            setIsUploadVisible(false);
        }
    };

    return (
        <div className="relative size-20 shrink-0">
            <Button
                variant="link"
                type="button"
                onClick={() => setIsUploadVisible((visible) => !visible)}
                aria-expanded={isUploadVisible}
                aria-label="Logo de la empresa"
                className="flex size-full h-full cursor-pointer items-center justify-center overflow-hidden rounded-2xl border-4 border-card bg-primary p-0 text-2xl font-semibold text-primary-foreground shadow-sm outline-none hover:no-underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
            >
                {url ? (
                    <img
                        src={url}
                        alt={`Logo de ${name}`}
                        className="size-full bg-white object-contain"
                    />
                ) : (
                    initialsOf(name) || <Building2 className="size-8" />
                )}
            </Button>

            {isUploadVisible && (
                <Button
                    type="button"
                    variant="secondary"
                    size="icon"
                    onClick={() => setIsDialogOpen(true)}
                    aria-label="Subir otra imagen"
                    title="Subir otra imagen"
                    className="absolute -right-2 -bottom-2 size-8 rounded-full border shadow-sm"
                >
                    <Camera />
                </Button>
            )}

            <CompanyLogoDialog
                open={isDialogOpen}
                onOpenChange={handleDialogChange}
            />
        </div>
    );
}

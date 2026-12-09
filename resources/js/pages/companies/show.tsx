import { Head } from '@inertiajs/react';
import { Pen } from 'lucide-react';
import { useState } from 'react';
import CompanyFormDialog from '@/components/companies/company-form-dialog';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import type { Company } from '@/types';

type ShowProps = {
    company: Company;
};

export default function Show({ company }: ShowProps) {
    const [isCreateDialogOpen, setIsCreateDialogOpen] = useState(false);

    return (
        <>
            <Head title={company.name} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <Heading
                        title={company.name}
                        description={company.ruc}
                    />
                    <CompanyFormDialog
                        open={isCreateDialogOpen}
                        onOpenChange={setIsCreateDialogOpen}
                        company={company}
                        title={company.name}
                        trigger={
                            <Button size={'sm'} variant={'ghost'}>
                                <Pen />
                            </Button>
                        }
                    />
                </div>
            </div>
        </>
    );
}

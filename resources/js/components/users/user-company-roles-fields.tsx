import { Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Field, FieldLabel } from '@/components/ui/field';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { CompanyRoleOption, UserCompanyRoles } from '@/types';

type CompanyOption = { id: number; name: string };

type Assignment = {
    /** Stable key for React; rows can be removed from the middle. */
    key: number;
    companyId: string;
    roles: string[];
};

type UserCompanyRolesFieldsProps = {
    companies: CompanyOption[];
    roles: CompanyRoleOption[];
    /** Roles the user already has, by company. */
    initial?: UserCompanyRoles[];
    errors: Record<string, string | undefined>;
};

let nextKey = 0;

const newAssignment = (companyId = '', roles: string[] = []): Assignment => ({
    key: nextKey++,
    companyId,
    roles,
});

/**
 * Companies a user works on and the roles in each one, sent as
 * `companies[i][id]` and `companies[i][roles][]`. A company can be chosen
 * once, so each select only offers the companies not chosen in other rows.
 */
export default function UserCompanyRolesFields({
    companies,
    roles,
    initial = [],
    errors,
}: UserCompanyRolesFieldsProps) {
    const [assignments, setAssignments] = useState<Assignment[]>(() =>
        initial.length > 0
            ? initial.map((assignment) =>
                  newAssignment(
                      String(assignment.company_id),
                      assignment.roles,
                  ),
              )
            : [newAssignment()],
    );

    const update = (key: number, changes: Partial<Assignment>) =>
        setAssignments((current) =>
            current.map((assignment) =>
                assignment.key === key
                    ? { ...assignment, ...changes }
                    : assignment,
            ),
        );

    const toggleRole = (assignment: Assignment, role: string) =>
        update(assignment.key, {
            roles: assignment.roles.includes(role)
                ? assignment.roles.filter((current) => current !== role)
                : [...assignment.roles, role],
        });

    const chosenCompanyIds = assignments.map(
        (assignment) => assignment.companyId,
    );
    const canAddCompany = assignments.length < companies.length;

    return (
        <fieldset className="grid gap-3">
            <legend className="mb-1 text-sm font-medium">
                Empresas y roles
            </legend>

            {assignments.map((assignment, index) => (
                <div
                    key={assignment.key}
                    className="grid gap-3 rounded-lg border p-3"
                >
                    <div className="flex items-start gap-2">
                        <Field className="flex-1">
                            <FieldLabel
                                htmlFor={`user-company-${assignment.key}`}
                                className="sr-only"
                            >
                                Empresa
                            </FieldLabel>
                            <Select
                                value={assignment.companyId}
                                onValueChange={(companyId) =>
                                    update(assignment.key, { companyId })
                                }
                            >
                                <SelectTrigger
                                    id={`user-company-${assignment.key}`}
                                    className="w-full"
                                    aria-invalid={
                                        !!errors[`companies.${index}.id`] ||
                                        undefined
                                    }
                                >
                                    <SelectValue placeholder="Selecciona la empresa" />
                                </SelectTrigger>
                                <SelectContent>
                                    {companies
                                        .filter(
                                            (company) =>
                                                String(company.id) ===
                                                    assignment.companyId ||
                                                !chosenCompanyIds.includes(
                                                    String(company.id),
                                                ),
                                        )
                                        .map((company) => (
                                            <SelectItem
                                                key={company.id}
                                                value={String(company.id)}
                                            >
                                                {company.name}
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                            <input
                                type="hidden"
                                name={`companies[${index}][id]`}
                                value={assignment.companyId}
                            />
                            <InputError
                                message={errors[`companies.${index}.id`]}
                            />
                        </Field>

                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() =>
                                setAssignments((current) =>
                                    current.filter(
                                        (other) => other.key !== assignment.key,
                                    ),
                                )
                            }
                            aria-label="Quitar empresa"
                            className="text-muted-foreground hover:text-destructive"
                        >
                            <Trash2 />
                        </Button>
                    </div>

                    <div className="flex flex-wrap gap-x-5 gap-y-2">
                        {roles.map((role) => {
                            const checkboxId = `user-company-${assignment.key}-${role.value}`;

                            return (
                                <Field
                                    key={role.value}
                                    orientation="horizontal"
                                    className="w-auto"
                                >
                                    <Checkbox
                                        id={checkboxId}
                                        name={`companies[${index}][roles][]`}
                                        value={role.value}
                                        checked={assignment.roles.includes(
                                            role.value,
                                        )}
                                        onCheckedChange={() =>
                                            toggleRole(assignment, role.value)
                                        }
                                    />
                                    <FieldLabel
                                        htmlFor={checkboxId}
                                        className="font-normal"
                                    >
                                        {role.label}
                                    </FieldLabel>
                                </Field>
                            );
                        })}
                    </div>
                    <InputError message={errors[`companies.${index}.roles`]} />
                </div>
            ))}

            <InputError message={errors.companies} />

            <div>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={!canAddCompany}
                    onClick={() =>
                        setAssignments((current) => [
                            ...current,
                            newAssignment(),
                        ])
                    }
                >
                    <Plus />
                    Agregar empresa
                </Button>
            </div>
        </fieldset>
    );
}

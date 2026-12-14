<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Contracts\PermissionsTeamResolver;

/**
 * The "team" of Spatie permissions is the current company, so the roles and
 * permissions of a user are always the ones of the company they work on.
 * A company set explicitly (e.g. to assign a role in another company) takes
 * precedence until it is cleared with null.
 */
class CompanyTeamResolver implements PermissionsTeamResolver
{
    protected int|string|null $companyId = null;

    public function setPermissionsTeamId(int|string|Model|null $id): void
    {
        $this->companyId = $id instanceof Model ? $id->getKey() : $id;
    }

    public function getPermissionsTeamId(): int|string|null
    {
        return $this->companyId ?? CurrentCompany::get()?->id;
    }
}

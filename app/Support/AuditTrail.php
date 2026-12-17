<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/**
 * Records every write of a model made by a signed-in user (create, update,
 * delete, restore) in audit_logs, with the old and new values.
 *
 * Writes outside a request with a user (seeders, console, queues) are not
 * recorded, nor those that skip the model events: query builder updates and
 * deletes, and the role assignments (a pivot table).
 */
final class AuditTrail
{
    public const ACTIONS = ['created', 'updated', 'deleted', 'restored'];

    /** Attributes never recorded besides the hidden ones of each model. */
    private const IGNORED = ['created_at', 'updated_at', 'remember_token'];

    public static function listen(): void
    {
        foreach (self::ACTIONS as $action) {
            Event::listen("eloquent.{$action}: *", function (string $event, array $payload) use ($action) {
                self::record($action, $payload[0]);
            });
        }
    }

    public static function record(string $action, Model $model): void
    {
        $user = Auth::user();

        if ($model instanceof AuditLog || $user === null) {
            return;
        }

        [$old, $new] = match ($action) {
            'created' => [null, self::visible($model, $model->getAttributes())],
            'updated' => self::changes($model),
            'deleted' => [self::visible($model, $model->getRawOriginal()), null],
            'restored' => [null, self::visible($model, $model->getAttributes())],
        };

        if ($action === 'updated' && $new === []) {
            return;
        }

        AuditLog::create([
            'user_id' => $user->getKey(),
            'company_id' => self::companyOf($model),
            'table' => $model->getTable(),
            'record_id' => $model->getKey(),
            'action' => $action,
            'ip_address' => request()->ip(),
            'agent' => Str::limit((string) request()->userAgent(), 500, ''),
            'old_data' => $old,
            'new_data' => $new,
        ]);
    }

    /**
     * The changed attributes, before and after.
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private static function changes(Model $model): array
    {
        $new = self::visible($model, $model->getChanges());

        return [array_intersect_key($model->getRawOriginal(), $new), $new];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function visible(Model $model, array $attributes): array
    {
        return array_diff_key($attributes, array_flip([...self::IGNORED, ...$model->getHidden()]));
    }

    /**
     * The company of the record; for records without one (documents, user
     * data, catalogs), the company the user works on.
     */
    private static function companyOf(Model $model): ?int
    {
        if ($model instanceof Company) {
            return $model->exists ? $model->getKey() : null;
        }

        return $model->getAttribute('company_id') ?? CurrentCompany::get()?->id;
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

trait Auditable
{
    protected static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }
            AuditLog::log('created', $model, null, $model->getAttributes());
        });

        static::updated(function (Model $model) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }
            $changed = $model->getChanges();
            if (! empty($changed)) {
                AuditLog::log('updated', $model, array_diff_key($model->getOriginal(), $changed), $changed);
            }
        });

        static::deleting(function (Model $model) {
            if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                return;
            }
            AuditLog::log('deleted', $model, $model->getAttributes(), null);
        });
    }
}

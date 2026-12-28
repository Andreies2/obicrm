<?php

namespace Modules\Core\Observers;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\Events\CrmRecordUpdated;
use Throwable;

class RealtimeModelObserver
{
    public function created(Model $model): void
    {
        $this->dispatch($model, 'created');
    }

    public function updated(Model $model): void
    {
        $this->dispatch($model, 'updated');
    }

    public function deleted(Model $model): void
    {
        $this->dispatch($model, 'deleted');
    }

    private function dispatch(Model $model, string $action): void
    {
        try {
            $entity = class_basename($model);
            $label = $model->number ?? $model->plate_number ?? $model->serial_number ?? $model->name ?? "#{$model->getKey()}";
            $companyId = $model->company_id ?? ($entity === 'Company' ? $model->getKey() : null);

            event(new CrmRecordUpdated(
                entity: $entity,
                recordId: $model->getKey(),
                action: $action,
                label: (string) $label,
                companyId: $companyId ? (int) $companyId : null,
            ));
        } catch (Throwable) {
            // Если WebSocket-сервер временно остановлен, сохранение записи в БД не блокируется
        }
    }
}
<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * @mixin Model
 * @method static void created(\Closure $callback)
 * @method static void updated(\Closure $callback)
 * @method static void deleted(\Closure $callback)
 * @method array getChanges()
 * @method array getOriginal(string|null $key = null, mixed $default = null)
 * @method array getAttributes()
 * @method string getMorphClass()
 * @method mixed getKey()
 */
trait HasAudit
{
    /**
     * Inicializa el trait para interceptar los eventos de Eloquent.
     */
    public static function bootHasAudit(): void
    {
        // Uso de cierres estáticos (static fn) para optimizar memoria al no vincular $this
        static::created(static fn (Model $model) => $model->recordAudit('created'));
        static::updated(static fn (Model $model) => $model->recordAudit('updated'));
        static::deleted(static fn (Model $model) => $model->recordAudit('deleted'));
    }

    /**
     * Procesa y registra la auditoría.
     */
    protected function recordAudit(string $event): void
    {
        $userId = Auth::guard('sanctum')->id() ?? Auth::id();
        if ($userId === null) {
            if ($this instanceof \App\Models\User && $this->id) {
                $userId = $this->id;
            } else {
                return;
            }
        }

        $ignoredAttributes = $this->getIgnoredAuditAttributes();

        $oldValues = null;
        $newValues = null;

        if ($event === 'updated') {
            // getChanges() de Laravel ya trae solo lo que se modificó
            $newValues = Arr::except($this->getChanges(), $ignoredAttributes);
            
            // Early return: si la modificación solo afectó columnas ignoradas, abortamos
            if (empty($newValues)) {
                return;
            }
            
            // Extraemos los valores originales solo de las llaves que efectivamente cambiaron
            $oldValues = Arr::only($this->getOriginal(), array_keys($newValues));
            
        } elseif ($event === 'created') {
            $newValues = Arr::except($this->getAttributes(), $ignoredAttributes);
        } elseif ($event === 'deleted') {
            $oldValues = Arr::except($this->getOriginal(), $ignoredAttributes);
        }

        AuditLog::create([
            'user_id' => $userId,
            
            // getMorphClass() en lugar de get_class() permite desacoplar el namespace de la DB
            'auditable_type' => $this->getMorphClass(), 
            'auditable_id' => $this->getKey(),
            
            'event' => $event,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            
            // Operador Nullsafe (?->) esencial si el modelo se modifica desde un Job o la CLI
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }

    /**
     * Define qué columnas excluir del log centralizado.
     */
    protected function getIgnoredAuditAttributes(): array
    {
        return [
            'created_at',
            'updated_at',
            'deleted_at',
            'password',
            'remember_token'
        ];
    }
}

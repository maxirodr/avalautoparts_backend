<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Identidad\Domain\Models\Area;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Identidad\Infrastructure\Mail\RecuperarContrasenaMail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Una persona que usa el sistema (§5.1). Lo que puede hacer sale de la matriz (Identidad, ADR-004),
 * nunca de este modelo.
 *
 * @property int $id
 * @property string $uuid
 * @property string $name
 * @property string|null $usuario
 * @property string $email
 * @property int|null $area_id
 * @property bool $activo
 * @property Carbon|null $ultimo_acceso_at
 * @property-read Area|null $area
 * @property-read Collection<int, Rol> $roles
 */
#[Fillable(['name', 'usuario', 'email', 'password', 'area_id', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acceso_at' => 'datetime',
            'activo' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /** @return BelongsToMany<Rol, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_user', 'user_id', 'rol_id');
    }

    /** @return BelongsTo<Area, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /** La recuperación sale solo por correo y por la cola de mail (§4, seguridad §1). */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        Mail::to($this->email)->queue(new RecuperarContrasenaMail($this->name, $this->email, $token));
    }
}

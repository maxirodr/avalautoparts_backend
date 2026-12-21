<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identidad\Database\Seeders\MatrizInicialSeeder;
use App\Modules\Identidad\Domain\Models\Rol;
use App\Modules\Predio\Domain\Models\Ubicacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Un usuario por rol para la puerta de roles (plan de pruebas §4.2 y §4.6) y los extra de §4.6.
 * Correos `@e2e.test`, contraseña de E2E_PASSWORD. Nunca en producción. Idempotente.
 */
final class E2eUsuariosSeeder extends Seeder
{
    public const string ROL_SIN_HORARIO = 'Sin horario (prueba)';

    /** @var array<string, array{nombre: string, roles: list<string>, sucursales: list<string>}> */
    private const array USUARIOS = [
        'administracion' => ['nombre' => 'Administración de Prueba', 'roles' => ['Administración'], 'sucursales' => ['Centro']],
        'predio' => ['nombre' => 'Predio de Prueba', 'roles' => ['Predio'], 'sucursales' => ['Parque Industrial']],
        'buscador' => ['nombre' => 'Buscador de Prueba', 'roles' => ['Buscador'], 'sucursales' => ['Parque Industrial']],
        'vendedor' => ['nombre' => 'Vendedor de Prueba', 'roles' => ['Vendedor'], 'sucursales' => ['Centro']],
        'deposito' => ['nombre' => 'Depósito de Prueba', 'roles' => ['Depósito y logística'], 'sucursales' => ['Ruta']],
        'facturacion' => ['nombre' => 'Facturación de Prueba', 'roles' => ['Facturación'], 'sucursales' => ['Centro']],
        'supervision' => ['nombre' => 'Supervisión de Prueba', 'roles' => ['Supervisión y dirección'], 'sucursales' => []],
        'sistema' => ['nombre' => 'Sistema de Prueba', 'roles' => ['Administrador'], 'sucursales' => []],
        'solo-lectura' => ['nombre' => 'Solo Lectura de Prueba', 'roles' => [MatrizInicialSeeder::SOLO_LECTURA], 'sucursales' => []],
        'multirol' => ['nombre' => 'Multirol de Prueba', 'roles' => ['Buscador', 'Predio'], 'sucursales' => ['Parque Industrial']],
        // Siempre afuera: su único rol no tiene ninguna franja, así que no depende de la hora en que corra la prueba.
        'fuera-de-horario' => ['nombre' => 'Fuera de Horario de Prueba', 'roles' => [self::ROL_SIN_HORARIO], 'sucursales' => ['Centro']],
        'otra-sucursal' => ['nombre' => 'Otra Sucursal de Prueba', 'roles' => ['Facturación'], 'sucursales' => ['Ruta']],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Los usuarios de prueba no se siembran en producción.');
        }

        $password = (string) config('security.e2e_password');
        if ($password === '') {
            throw new RuntimeException('Falta E2E_PASSWORD en el .env para sembrar los usuarios de prueba.');
        }

        $hash = Hash::make($password);

        Rol::query()->updateOrCreate(['nombre' => self::ROL_SIN_HORARIO], ['activo' => true, 'franja_acceso' => []]);

        foreach (self::USUARIOS as $usuario => $datos) {
            $user = User::query()->updateOrCreate(
                ['email' => "{$usuario}@e2e.test"],
                ['name' => $datos['nombre'], 'usuario' => $usuario, 'password' => $hash, 'activo' => true],
            );

            $user->roles()->sync(Rol::query()->whereIn('nombre', $datos['roles'])->pluck('id')->all());

            DB::table('user_ubicacion')->where('user_id', $user->id)->delete();
            foreach (Ubicacion::query()->whereIn('nombre', $datos['sucursales'])->pluck('id') as $i => $ubicacionId) {
                DB::table('user_ubicacion')->insert([
                    'user_id' => $user->id, 'ubicacion_id' => $ubicacionId, 'principal' => $i === 0, 'created_at' => now(),
                ]);
            }
        }
    }
}

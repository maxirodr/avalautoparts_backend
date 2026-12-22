<?php

declare(strict_types=1);

namespace App\Modules\Identidad\Domain;

/**
 * Hasta dónde llega quien administra personas (§5.2, ADR-004 §5 y §6):
 *  - el administrador general toca todo, incluidos los protegidos y a los otros administradores;
 *  - con el casillero de usuarios, a todas las personas, salvo los protegidos y los administradores generales;
 *  - el administrador de un área, solo a la gente de sus áreas y solo con permisos de sus áreas.
 *  - con el casillero de consultar, ve a todas las personas y no cambia nada.
 * Nadie que no sea administrador general se cambia a sí mismo (sin escalamiento).
 */
final readonly class AlcanceDeAdministracion
{
    /** Los permisos que solo reparte el administrador general, aunque no estén marcados como protegidos. */
    public const array DEL_ADMINISTRADOR_GENERAL = ['identidad.administrar_todo', 'identidad.permisos_protegidos'];

    /**
     * @param  list<int>  $areaIds  áreas que administra por delegación (`user_area_admin`)
     * @param  list<int>  $rolesPropios  roles que tiene quien administra
     */
    public function __construct(
        public int $actorId,
        public bool $general,
        public bool $todasLasPersonas,
        public bool $tocaProtegidos,
        public array $areaIds,
        public bool $consulta = false,
        public bool $editaTodaLaMatriz = false,
        public array $rolesPropios = [],
    ) {}

    /** Entra al panel de permisos para cambiar algo: con el casillero de roles, o como administrador de un área. */
    public function abreLaMatriz(): bool
    {
        return $this->editaTodaLaMatriz || $this->areaIds !== [];
    }

    /** El administrador de un área (sin el casillero de roles) ve y edita solo lo de sus áreas en el panel. */
    public function matrizPorArea(): bool
    {
        return ! $this->editaTodaLaMatriz && $this->areaIds !== [];
    }

    /** La columna de un rol aparece en su panel. */
    public function veRol(?int $areaId): bool
    {
        return ! $this->matrizPorArea() || ($areaId !== null && in_array($areaId, $this->areaIds, true));
    }

    /** Cambia los casilleros, el nombre o el estado de un rol: no los fijos ni uno que tiene él mismo (sin escalamiento). */
    public function editaRol(int $rolId, ?int $areaId, bool $fijo): bool
    {
        if ($this->editaTodaLaMatriz) {
            return true;
        }

        return $this->matrizPorArea() && $this->veRol($areaId) && ! $fijo && ! in_array($rolId, $this->rolesPropios, true);
    }

    /** La fila de un permiso aparece en su panel (y la puede tildar): de sus áreas, nunca protegidos ni los del administrador general. */
    public function vePermisoEnLaMatriz(string $clave, int $areaId, bool $protegido): bool
    {
        if (! $this->matrizPorArea()) {
            return true;
        }

        return ! $protegido && ! in_array($clave, self::DEL_ADMINISTRADOR_GENERAL, true) && in_array($areaId, $this->areaIds, true);
    }

    public function administraPersonas(): bool
    {
        return $this->general || $this->todasLasPersonas || $this->areaIds !== [];
    }

    /** Abre la pantalla de Usuarios: para administrar o solo para mirar. */
    public function vePersonas(): bool
    {
        return $this->administraPersonas() || $this->consulta;
    }

    /** Ve a todas las personas, de cualquier área. */
    public function veATodas(): bool
    {
        return $this->consulta || ! $this->soloPorArea();
    }

    public function soloPorArea(): bool
    {
        return ! $this->general && ! $this->todasLasPersonas;
    }

    public function alcanzaArea(?int $areaId): bool
    {
        if (! $this->soloPorArea()) {
            return true;
        }

        return $areaId !== null && in_array($areaId, $this->areaIds, true);
    }

    /** Ver a una persona en el listado y su ficha. */
    public function vePersona(?int $areaId): bool
    {
        return $this->consulta || ($this->administraPersonas() && $this->alcanzaArea($areaId));
    }

    /**
     * Cambiar a una persona: sus datos, sus roles o sus ajustes.
     *
     * @param  bool  $esAdministradorGeneral  la persona tocada lo es
     * @param  bool  $administraAlgo  la persona tocada administra personas (por casillero o por área)
     */
    public function editaPersona(int $userId, ?int $areaId, bool $esAdministradorGeneral, bool $administraAlgo): bool
    {
        if ($this->general) {
            return true;
        }

        if ($userId === $this->actorId || $esAdministradorGeneral || ! $this->administraPersonas() || ! $this->alcanzaArea($areaId)) {
            return false;
        }

        return ! ($this->soloPorArea() && $administraAlgo);
    }

    public function otorgaPermiso(string $clave, int $areaId, bool $protegido): bool
    {
        if (! $this->administraPersonas()) {
            return false;
        }

        if ($protegido && ! $this->tocaProtegidos) {
            return false;
        }

        if (in_array($clave, self::DEL_ADMINISTRADOR_GENERAL, true)) {
            return $this->general;
        }

        return $this->alcanzaArea($areaId);
    }

    /**
     * Un rol se asigna o se quita si cada uno de sus permisos se puede otorgar.
     *
     * @param  list<array{clave: string, area_id: int, protegido: bool}>  $permisos
     */
    public function asignaRol(array $permisos): bool
    {
        if (! $this->administraPersonas()) {
            return false;
        }

        foreach ($permisos as $permiso) {
            if (! $this->otorgaPermiso($permiso['clave'], $permiso['area_id'], $permiso['protegido'])) {
                return false;
            }
        }

        return true;
    }
}

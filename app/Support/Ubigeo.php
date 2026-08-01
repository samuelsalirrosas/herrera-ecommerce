<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class Ubigeo
{
    /**
     * Dataset vendorizado desde joseluisq/ubigeos-peru (resources/data/ubigeo/*.json).
     * departamentos.json es una lista plana; provincias.json y distritos.json vienen
     * pre-agrupados por el id del padre (id_departamento => [provincias]), lo que evita
     * tener que filtrar por id_padre_ubigeo en cada llamada.
     *
     * @var array<string, array>|null
     */
    protected static ?array $departamentos = null;
    protected static ?array $provincias = null;
    protected static ?array $distritos = null;

    /** @return array<int, array{id: string, nombre: string}> */
    public static function departamentos(): array
    {
        return collect(self::cargar('departamentos'))
            ->map(fn ($d) => ['id' => $d['id_ubigeo'], 'nombre' => $d['nombre_ubigeo']])
            ->sortBy('nombre')
            ->values()
            ->all();
    }

    /** @return array<int, array{id: string, nombre: string}> */
    public static function provinciasDe(?string $departamentoId): array
    {
        if (! $departamentoId) {
            return [];
        }

        return collect(self::cargar('provincias')[$departamentoId] ?? [])
            ->map(fn ($p) => ['id' => $p['id_ubigeo'], 'nombre' => $p['nombre_ubigeo']])
            ->sortBy('nombre')
            ->values()
            ->all();
    }

    /** @return array<int, array{id: string, nombre: string}> */
    public static function distritosDe(?string $provinciaId): array
    {
        if (! $provinciaId) {
            return [];
        }

        return collect(self::cargar('distritos')[$provinciaId] ?? [])
            ->map(fn ($d) => ['id' => $d['id_ubigeo'], 'nombre' => $d['nombre_ubigeo']])
            ->sortBy('nombre')
            ->values()
            ->all();
    }

    /**
     * Variantes por nombre (en vez de id) de provinciasDe()/distritosDe(), para
     * formularios (ej. ShippingZoneResource en Filament) donde el valor guardado
     * es el nombre de ubigeo, no el id -- evita que cada caller repita la búsqueda
     * "nombre -> id" antes de poder usar provinciasDe()/distritosDe().
     *
     * @return array<int, array{id: string, nombre: string}>
     */
    public static function provinciasDeNombre(?string $departamentoNombre): array
    {
        if (! $departamentoNombre) {
            return [];
        }

        $departamento = collect(self::departamentos())->firstWhere('nombre', $departamentoNombre);

        return self::provinciasDe($departamento['id'] ?? null);
    }

    /**
     * Requiere también el nombre del departamento porque el nombre de una provincia
     * no es único a nivel nacional (puede repetirse en departamentos distintos) --
     * sin ese contexto, buscar la provincia solo por nombre sería ambiguo.
     *
     * @return array<int, array{id: string, nombre: string}>
     */
    public static function distritosDeNombre(?string $provinciaNombre, ?string $departamentoNombre): array
    {
        if (! $provinciaNombre || ! $departamentoNombre) {
            return [];
        }

        $provincia = collect(self::provinciasDeNombre($departamentoNombre))->firstWhere('nombre', $provinciaNombre);

        return self::distritosDe($provincia['id'] ?? null);
    }

    public static function nombre(?string $id): ?string
    {
        if (! $id) {
            return null;
        }

        foreach (self::cargar('departamentos') as $d) {
            if ($d['id_ubigeo'] === $id) {
                return $d['nombre_ubigeo'];
            }
        }

        foreach (self::cargar('provincias') as $provinciasDelDepartamento) {
            foreach ($provinciasDelDepartamento as $p) {
                if ($p['id_ubigeo'] === $id) {
                    return $p['nombre_ubigeo'];
                }
            }
        }

        foreach (self::cargar('distritos') as $distritosDeLaProvincia) {
            foreach ($distritosDeLaProvincia as $d) {
                if ($d['id_ubigeo'] === $id) {
                    return $d['nombre_ubigeo'];
                }
            }
        }

        return null;
    }

    protected static function cargar(string $nivel): array
    {
        return match ($nivel) {
            'departamentos' => self::$departamentos ??= self::leerJson($nivel),
            'provincias' => self::$provincias ??= self::leerJson($nivel),
            'distritos' => self::$distritos ??= self::leerJson($nivel),
        };
    }

    protected static function leerJson(string $nivel): array
    {
        return json_decode(File::get(resource_path("data/ubigeo/{$nivel}.json")), true);
    }
}

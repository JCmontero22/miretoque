<?php
declare(strict_types=1);

namespace App\Core;

/** Base de los modelos: cada clase hija dice cuál es su tabla. */
abstract class Modelo
{
    protected const TABLA = '';

    public static function buscar(int $id): ?array
    {
        return BaseDatos::una('SELECT * FROM ' . static::TABLA . ' WHERE id = ?', [$id]);
    }

    /** Busca un registro solo si es de ese salón. Así un salón nunca toca lo de otra. */
    public static function deSalon(int $id, int $salonId): array
    {
        return BaseDatos::una('SELECT * FROM ' . static::TABLA . ' WHERE id = ? AND salon_id = ?', [$id, $salonId])
            ?? throw new ErrorUsuario('Ese registro ya no existe.', 404);
    }

    /** Las claves de $datos las escribe el código, nunca el usuario. */
    public static function crear(array $datos): int
    {
        $columnas = implode(', ', array_keys($datos));
        $signos = implode(', ', array_fill(0, count($datos), '?'));
        BaseDatos::ejecutar('INSERT INTO ' . static::TABLA . " ($columnas) VALUES ($signos)", array_values($datos));
        return BaseDatos::ultimoId();
    }

    public static function actualizar(int $id, array $datos): void
    {
        $pares = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($datos)));
        BaseDatos::ejecutar('UPDATE ' . static::TABLA . " SET $pares WHERE id = ?", [...array_values($datos), $id]);
    }

    public static function eliminar(int $id): void
    {
        BaseDatos::ejecutar('DELETE FROM ' . static::TABLA . ' WHERE id = ?', [$id]);
    }
}

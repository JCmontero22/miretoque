<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\Modelo;

final class Profesional extends Modelo
{
    protected const TABLA = 'profesionales_miretoque';

    /** Cada profesional trae 'servicios' con los que hace; todos, si todos_servicios es 1. */
    public static function lista(int $salonId, bool $soloActivos = false): array
    {
        $filas = BaseDatos::todas('SELECT * FROM profesionales_miretoque WHERE salon_id = ?' . ($soloActivos ? ' AND activo = 1' : '') . ' ORDER BY id', [$salonId]);
        foreach ($filas as &$b) {
            $b['servicios'] = self::servicios((int) $b['id']);
        }
        return $filas;
    }

    public static function servicios(int $id): array
    {
        return array_map('intval', array_column(BaseDatos::todas('SELECT servicio_id FROM profesional_servicio_miretoque WHERE profesional_id = ?', [$id]), 'servicio_id'));
    }

    /** Quienes hacen todos esos servicios, para atender la cita completa. */
    public static function queHacen(int $salonId, array $servicios): array
    {
        return array_values(array_filter(self::lista($salonId, true), fn ($p) => $p['todos_servicios'] || !array_diff($servicios, $p['servicios'])));
    }

    public static function guardarServicios(int $id, array $servicios): void
    {
        BaseDatos::ejecutar('DELETE FROM profesional_servicio_miretoque WHERE profesional_id = ?', [$id]);
        foreach ($servicios as $s) {
            BaseDatos::ejecutar('INSERT INTO profesional_servicio_miretoque (profesional_id, servicio_id) VALUES (?, ?)', [$id, $s]);
        }
    }
}

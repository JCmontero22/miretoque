<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;
use App\Services\Reloj;

final class Cita extends Modelo
{
    protected const TABLA = 'citas_miretoque';
    public const PENDIENTE = 'pendiente';
    public const ATENDIDA = 'atendida';
    public const NO_ASISTIO = 'no_asistio';
    public const CANCELADA = 'cancelada';
    public const NOMBRES = [self::PENDIENTE => 'Pendiente', self::ATENDIDA => 'Atendida', self::NO_ASISTIO => 'No asistió', self::CANCELADA => 'Cancelada'];

    public static function porToken(string $token): array
    {
        return BaseDatos::una('SELECT * FROM citas_miretoque WHERE token = ?', [$token]) ?? throw new ErrorUsuario('No encontramos esa cita.', 404);
    }

    /** Detalle de la cita: cada servicio con el precio y la duración que tenía al agendar. */
    public static function servicios(int $id): array
    {
        return BaseDatos::todas('SELECT * FROM cita_servicio_miretoque WHERE cita_id = ? ORDER BY id', [$id]);
    }

    public static function guardarServicios(int $id, array $servicios): void
    {
        foreach ($servicios as $s) {
            BaseDatos::ejecutar('INSERT INTO cita_servicio_miretoque (cita_id, servicio_id, nombre, precio, precio_desde, duracion) VALUES (?, ?, ?, ?, ?, ?)',
                [$id, $s['id'], $s['nombre'], $s['precio'], $s['precio_desde'], $s['duracion']]);
        }
    }

    public static function delDia(int $salonId, string $fecha): array
    {
        return BaseDatos::todas('SELECT * FROM citas_miretoque WHERE salon_id = ? AND fecha = ? ORDER BY inicio, id', [$salonId, $fecha]);
    }

    public static function pendientesDeTelefono(int $salonId, string $telefono, string $hoy): int
    {
        $digitos = fn ($t) => preg_replace('/\D/', '', $t);
        $filas = BaseDatos::todas('SELECT telefono FROM citas_miretoque WHERE salon_id = ? AND fecha >= ? AND estado = "pendiente"', [$salonId, $hoy]);
        return count(array_filter($filas, fn ($f) => $digitos($f['telefono']) === $digitos($telefono)));
    }

    /** Citas pendientes de un profesional que todavía no empiezan. */
    public static function proximas(int $profesionalId, array $ahora): int
    {
        return (int) BaseDatos::valor(
            'SELECT COUNT(*) FROM citas_miretoque WHERE profesional_id = ? AND estado = "pendiente" AND (fecha > ? OR (fecha = ? AND inicio >= ?))',
            [$profesionalId, $ahora['fecha'], $ahora['fecha'], $ahora['minuto']]
        );
    }

    public static function puedeCancelar(array $cita, string $zona): bool
    {
        $n = Reloj::en($zona);
        return $cita['estado'] === self::PENDIENTE && ($cita['fecha'] > $n['fecha'] || ($cita['fecha'] === $n['fecha'] && $cita['inicio'] > $n['minuto']));
    }

    /** ¿Otra cita vigente del mismo profesional ocupa ese espacio? */
    public static function seCruza(array $c): bool
    {
        return (bool) BaseDatos::valor(
            'SELECT COUNT(*) FROM citas_miretoque WHERE id <> ? AND profesional_id = ? AND fecha = ? AND estado <> "cancelada" AND inicio < ? AND inicio + duracion > ?',
            [$c['id'], $c['profesional_id'], $c['fecha'], $c['inicio'] + $c['duracion'], $c['inicio']]
        );
    }
}

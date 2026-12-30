<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;
use App\Services\Suscripcion;

final class Pago extends Modelo
{
    protected const TABLA = 'pagos_miretoque';

    public static function lista(int $salonId): array
    {
        return BaseDatos::todas('SELECT * FROM pagos_miretoque WHERE salon_id = ? ORDER BY id DESC', [$salonId]);
    }

    public static function recibidoEnMes(string $mes): int
    {
        return (int) BaseDatos::valor('SELECT COALESCE(SUM(valor), 0) FROM pagos_miretoque WHERE fecha BETWEEN ? AND LAST_DAY(?)', ["$mes-01", "$mes-01"]);
    }

    /** El pago suma desde el vencimiento; si ya estaba pausada, desde hoy, para no cobrar los días sin servicio. */
    public static function registrar(int $salonId, int $meses, int $valor, string $nota): void
    {
        BaseDatos::transaccion(function () use ($salonId, $meses, $valor, $nota) {
            $b = Salon::bloquear($salonId);
            $hoy = Suscripcion::hoy();
            $hasta = Suscripcion::sumarMeses((new Suscripcion($b))->estado === Suscripcion::PAUSADA ? $hoy : $b['pagado_hasta'], $meses);
            self::crear([
                'salon_id' => $salonId, 'fecha' => $hoy, 'meses' => $meses, 'valor' => $valor, 'nota' => $nota,
                'hasta' => $hasta, 'antes_hasta' => $b['pagado_hasta'], 'antes_pagado' => $b['ha_pagado'],
            ]);
            Salon::actualizar($salonId, ['pagado_hasta' => $hasta, 'ha_pagado' => 1]);
        });
    }

    public static function anularUltimo(int $salonId): void
    {
        BaseDatos::transaccion(function () use ($salonId) {
            $b = Salon::bloquear($salonId);
            $p = self::lista($salonId)[0] ?? throw new ErrorUsuario('No hay pagos para anular.');
            if ($b['pagado_hasta'] !== $p['hasta']) {
                throw new ErrorUsuario('Cambiaste el vencimiento después de ese pago. Corrige la fecha a mano.');
            }
            self::eliminar((int) $p['id']);
            Salon::actualizar($salonId, ['pagado_hasta' => $p['antes_hasta'], 'ha_pagado' => $p['antes_pagado']]);
        });
    }
}

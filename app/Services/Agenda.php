<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Models\Salon;
use App\Models\Profesional;
use App\Models\Cita;
use App\Models\Servicio;

/** Decide qué horas están libres y hace las reservas. */
final class Agenda
{
    public const PASO = 15;      // cada cuántos minutos se ofrece una hora
    public const MAX_DIAS = 60;  // hasta cuántos días adelante se puede agendar
    private const MAX_PENDIENTES = 4;

    /** Horas en que caben todos los servicios seguidos. Sin profesional, junta las de todo el equipo. */
    public function horas(array $salon, array $servicioIds, ?int $profesionalId, string $fecha): array
    {
        [, $opciones] = $this->opciones($salon, $servicioIds, $profesionalId, $fecha);
        $horas = array_values(array_unique(array_merge(...array_column($opciones, 'horas'))));
        sort($horas);
        return $horas;
    }

    /** Reserva la cita y devuelve su código. */
    public function reservar(array $salon, array $servicioIds, ?int $profesionalId, string $fecha, int $inicio, array $cliente): string
    {
        return BaseDatos::transaccion(function () use ($salon, $servicioIds, $profesionalId, $fecha, $inicio, $cliente) {
            // Primero se bloquea el salón: dos reservas a la vez se atienden una después de la otra,
            // y la segunda ya ve la hora ocupada. Debe ser la primera consulta de la transacción.
            $salon = Salon::bloquear((int) $salon['id']);
            [$servicios, $opciones] = $this->opciones($salon, $servicioIds, $profesionalId, $fecha);
            $libres = array_values(array_filter($opciones, fn ($o) => in_array($inicio, $o['horas'], true)));
            if (!$libres) {
                throw new ErrorUsuario('Esa hora se acaba de ocupar. Elige otra.', 409);
            }
            if (Cita::pendientesDeTelefono((int) $salon['id'], $cliente['telefono'], Reloj::en($salon['zona_horaria'])['fecha']) >= self::MAX_PENDIENTES) {
                throw new ErrorUsuario('Ese teléfono ya tiene 4 citas pendientes. Llama al salón para agendar más.');
            }
            // Si eligió "Cualquiera", la toma quien tenga menos citas ese día.
            usort($libres, fn ($a, $b) => $a['citas'] <=> $b['citas']);
            $profesional = $libres[0]['profesional'];
            $token = bin2hex(random_bytes(16));
            $id = Cita::crear($cliente + [
                'token' => $token, 'salon_id' => $salon['id'], 'profesional_id' => $profesional['id'],
                'fecha' => $fecha, 'inicio' => $inicio, 'duracion' => self::suma($servicios, 'duracion'), 'precio' => self::suma($servicios, 'precio'),
                'precio_desde' => (int) (self::suma($servicios, 'precio_desde') > 0), 'servicios' => implode(', ', array_column($servicios, 'nombre')), 'profesional' => $profesional['nombre'],
            ]);
            Cita::guardarServicios($id, $servicios);
            return $token;
        });
    }

    /** @return array{0: array, 1: array} los servicios y, por cada profesional que los hace todos, sus horas libres */
    private function opciones(array $salon, array $servicioIds, ?int $profesionalId, string $fecha): array
    {
        if ((new Suscripcion($salon))->estado === Suscripcion::PAUSADA) {
            throw new ErrorUsuario('Este salón no recibe citas en línea por ahora.');
        }
        $id = (int) $salon['id'];
        $servicios = Servicio::elegidos($id, $servicioIds);
        $duracion = self::suma($servicios, 'duracion');
        $profesionales = array_filter(Profesional::queHacen($id, $servicioIds), fn ($b) => $profesionalId === null || (int) $b['id'] === $profesionalId);
        if (!$profesionales) {
            throw new ErrorUsuario($profesionalId ? 'Esa persona no hace todos los servicios que elegiste.' : 'Nadie del equipo hace todos esos servicios. Agéndalos en citas separadas.');
        }
        $ahora = Reloj::en($salon['zona_horaria']);
        $citas = array_filter(Cita::delDia($id, $fecha), fn ($c) => $c['estado'] !== Cita::CANCELADA);
        $general = Salon::horario($id);
        $cerrada = in_array($fecha, Salon::diasCerrados($id), true);
        $opciones = [];
        foreach ($profesionales as $b) {
            $suyas = array_filter($citas, fn ($c) => (int) $c['profesional_id'] === (int) $b['id']);
            $propio = $b['horario_propio'] ? Salon::horario($id, (int) $b['id']) : $general;
            $libra = $cerrada || in_array($fecha, Salon::diasCerrados($id, (int) $b['id']), true);
            $opciones[] = [
                'profesional' => $b, 'citas' => count($suyas),
                'horas' => $libra ? [] : self::libres($general, $propio, $duracion, $fecha, $suyas, $ahora),
            ];
        }
        return [$servicios, $opciones];
    }

    private static function suma(array $servicios, string $campo): int
    {
        return array_sum(array_map('intval', array_column($servicios, $campo)));
    }

    /** Horas en que cabe la cita completa, dentro del horario del salón y del profesional, sin cruzarse con otra. */
    public static function libres(array $general, array $propio, int $duracion, string $fecha, array $citas, array $ahora): array
    {
        $a = $general[dia_semana($fecha)] ?? null;
        $b = $propio[dia_semana($fecha)] ?? null;
        if (!$a || !$b || $fecha < $ahora['fecha'] || $fecha > sumar_dias($ahora['fecha'], self::MAX_DIAS)) {
            return [];
        }
        $cabe = fn ($h, $ini, $fin) => $ini >= $h['abre'] && $fin <= $h['cierra']
            && ($h['descanso_inicio'] === null || $fin <= $h['descanso_inicio'] || $ini >= $h['descanso_fin']);
        $horas = [];
        $desde = (int) ceil(max($a['abre'], $b['abre']) / self::PASO) * self::PASO;
        for ($t = $desde; $t + $duracion <= min($a['cierra'], $b['cierra']); $t += self::PASO) {
            $fin = $t + $duracion;
            if (($fecha === $ahora['fecha'] && $t <= $ahora['minuto']) || !$cabe($a, $t, $fin) || !$cabe($b, $t, $fin)) {
                continue;
            }
            foreach ($citas as $c) {
                if ($t < $c['inicio'] + $c['duracion'] && $fin > $c['inicio']) {
                    continue 2;
                }
            }
            $horas[] = $t;
        }
        return $horas;
    }
}

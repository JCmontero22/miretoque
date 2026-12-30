<?php
declare(strict_types=1);

namespace App\Services;

final class Calendario
{
    /** Archivo de calendario con aviso una hora antes (iPhone y Mac). */
    public static function ics(array $cita, array $salon): string
    {
        $t = fn (string $v) => str_replace(["\r", "\n"], ['', '\n'], addcslashes($v, '\\;,'));
        [$ini, $fin] = self::momentos($cita, $salon);
        $titulo = $t("Cita en {$salon['nombre']}");
        return implode("\r\n", [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . $t(marca()) . '//ES', 'METHOD:PUBLISH', 'BEGIN:VEVENT',
            "UID:{$cita['token']}", "DTSTAMP:$ini", "DTSTART:$ini", "DTEND:$fin", "SUMMARY:$titulo", 'LOCATION:' . $t(lugar($salon)),
            'DESCRIPTION:' . $t("{$cita['servicios']} con {$cita['profesional']}"),
            'BEGIN:VALARM', 'ACTION:DISPLAY', "DESCRIPTION:$titulo", 'TRIGGER:-PT1H', 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR', '',
        ]);
    }

    public static function google(array $cita, array $salon): string
    {
        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE', 'text' => "Cita en {$salon['nombre']}", 'dates' => implode('/', self::momentos($cita, $salon)),
            'details' => "{$cita['servicios']} con {$cita['profesional']}", 'location' => lugar($salon),
        ]);
    }

    private static function momentos(array $c, array $b): array
    {
        return [Reloj::utc($c['fecha'], (int) $c['inicio'], $b['zona_horaria']), Reloj::utc($c['fecha'], $c['inicio'] + $c['duracion'], $b['zona_horaria'])];
    }
}

<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controlador;
use App\Models\Salon;
use App\Models\Profesional;
use App\Models\Servicio;
use App\Services\Reloj;
use App\Services\Suscripcion;

/** Páginas públicas: inicio y página de cada salón. */
final class SitioController extends Controlador
{
    public function inicio(): void
    {
        $this->vista('inicio', ['titulo' => marca() . ': reserva tu cita de belleza', 'salones' => Salon::disponibles(), 'js' => ['listas']]);
    }

    public function salon(string $slug): void
    {
        $b = Salon::porSlug($slug);
        $id = (int) $b['id'];
        $servicios = Servicio::lista($id, true);
        $profesionales = Profesional::lista($id, true);
        $conEquipo = array_filter($servicios, fn ($s) => array_filter($profesionales, fn ($r) => $r['todos_servicios'] || in_array((int) $s['id'], $r['servicios'], true)));
        $this->vista('salon', [
            'titulo' => "Reserva en {$b['nombre']}", 'descripcion' => $b['descripcion'] ?: 'Elige tus servicios, quién te atiende y la hora. Sin llamadas ni esperas.',
            'imagen' => $b['logo'] ? url("/logos/{$b['logo']}") : '', 'salon' => $b, 'grupos' => Servicio::porCategoria($servicios), 'profesionales' => $profesionales,
            'horario' => Salon::horario($id), 'cerrados' => Salon::diasCerrados($id), 'hoy' => Reloj::en($b['zona_horaria'])['fecha'],
            'listo' => $conEquipo && (new Suscripcion($b))->estado !== Suscripcion::PAUSADA, 'js' => ['reservar'],
        ]);
    }
}

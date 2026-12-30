<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;
use App\Services\Suscripcion;

final class Salon extends Modelo
{
    protected const TABLA = 'salones_miretoque';
    public const COLORES = ['#b8607c', '#8c4a5e', '#a8685a', '#84699a', '#56786f', '#3b2029'];
    /** Enlaces que usa la propia página. */
    private const RESERVADOS = ['admin', 'panel', 'entrar', 'salir', 'registro', 'olvide', 'install', 'restablecer', 'cita', 'citas', 'horas', 'reservar',
        'assets', 'logos', 'public', 'app', 'config', 'database', 'bin', 'pruebas', 'index'];

    public static function porSlug(string $slug): array
    {
        return BaseDatos::una('SELECT * FROM salones_miretoque WHERE slug = ?', [$slug]) ?? throw new ErrorUsuario('No encontramos ese salón.', 404);
    }

    /** Lee el salón y lo bloquea hasta que termine la transacción. */
    public static function bloquear(int $id): array
    {
        return BaseDatos::una('SELECT * FROM salones_miretoque WHERE id = ? FOR UPDATE', [$id]) ?? throw new ErrorUsuario('Ese salón ya no existe.', 404);
    }

    /** Salones con la suscripción vigente y al menos un servicio que alguien haga. */
    public static function disponibles(): array
    {
        return BaseDatos::todas(
            'SELECT b.*, MIN(s.precio) AS desde, COUNT(DISTINCT r.id) AS profesionales, GROUP_CONCAT(DISTINCT s.nombre SEPARATOR " ") AS servicios, GROUP_CONCAT(DISTINCT s.categoria) AS categorias
             FROM salones_miretoque b
             JOIN servicios_miretoque s ON s.salon_id = b.id AND s.activo = 1
             JOIN profesionales_miretoque r ON r.salon_id = b.id AND r.activo = 1
              AND (r.todos_servicios = 1 OR EXISTS (SELECT 1 FROM profesional_servicio_miretoque x WHERE x.profesional_id = r.id AND x.servicio_id = s.id))
             WHERE b.pagado_hasta >= ?
             GROUP BY b.id ORDER BY b.nombre',
            [sumar_dias(Suscripcion::hoy(), -Suscripcion::DIAS_PLAZO)]
        );
    }

    public static function slugLibre(string $nombre): string
    {
        $base = self::hacerSlug($nombre);
        if (strlen($base) < 3) {
            $base = 'salon';
        }
        for ($slug = $base, $i = 2; in_array($slug, self::RESERVADOS, true) || self::slugOcupado($slug); $i++) {
            $slug = "$base-$i";
        }
        return $slug;
    }

    public static function validarSlug(mixed $texto, int $propia): string
    {
        $slug = self::hacerSlug(is_string($texto) ? $texto : '');
        if (strlen($slug) < 3 || in_array($slug, self::RESERVADOS, true)) {
            throw new ErrorUsuario('Elige otro enlace: mínimo 3 letras o números.');
        }
        if (self::slugOcupado($slug, $propia)) {
            throw new ErrorUsuario('Ese enlace ya lo usa otro salón.');
        }
        return $slug;
    }

    private static function slugOcupado(string $slug, int $menos = 0): bool
    {
        return (bool) BaseDatos::valor('SELECT COUNT(*) FROM salones_miretoque WHERE slug = ? AND id <> ?', [$slug, $menos]);
    }

    private static function hacerSlug(string $s): string
    {
        $s = strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
        return trim(substr(trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-'), 0, 40), '-');
    }

    /** Horario del salón o, si se indica, el propio de un profesional: [dia => fila]. */
    public static function horario(int $id, ?int $profesionalId = null): array
    {
        $filas = BaseDatos::todas('SELECT dia, abre, cierra, descanso_inicio, descanso_fin FROM horarios_miretoque WHERE salon_id = ? AND profesional_id <=> ?', [$id, $profesionalId]);
        return array_column($filas, null, 'dia');
    }

    public static function guardarHorario(int $id, ?int $profesionalId, array $horario): void
    {
        BaseDatos::ejecutar('DELETE FROM horarios_miretoque WHERE salon_id = ? AND profesional_id <=> ?', [$id, $profesionalId]);
        foreach ($horario as $dia => $h) {
            BaseDatos::ejecutar(
                'INSERT INTO horarios_miretoque (salon_id, profesional_id, dia, abre, cierra, descanso_inicio, descanso_fin) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$id, $profesionalId, $dia, $h['abre'], $h['cierra'], $h['descanso_inicio'], $h['descanso_fin']]
            );
        }
    }

    public static function diasCerrados(int $id, ?int $profesionalId = null): array
    {
        return array_column(BaseDatos::todas('SELECT fecha FROM dias_libres_miretoque WHERE salon_id = ? AND profesional_id <=> ? ORDER BY fecha', [$id, $profesionalId]), 'fecha');
    }

    public static function guardarDiasCerrados(int $id, ?int $profesionalId, array $fechas): void
    {
        BaseDatos::ejecutar('DELETE FROM dias_libres_miretoque WHERE salon_id = ? AND profesional_id <=> ?', [$id, $profesionalId]);
        foreach ($fechas as $f) {
            BaseDatos::ejecutar('INSERT INTO dias_libres_miretoque (salon_id, profesional_id, fecha) VALUES (?, ?, ?)', [$id, $profesionalId, $f]);
        }
    }

    /** Todas, con su correo y sus citas de los últimos 30 días, para el administrador. */
    public static function paraAdmin(): array
    {
        $hoy = Suscripcion::hoy();
        return BaseDatos::todas(
            'SELECT b.*, u.correo, (SELECT COUNT(*) FROM citas_miretoque c WHERE c.salon_id = b.id AND c.estado <> "cancelada" AND c.fecha > ? AND c.fecha <= ?) AS recientes
             FROM salones_miretoque b LEFT JOIN usuarios_miretoque u ON u.salon_id = b.id ORDER BY b.pagado_hasta, b.id',
            [sumar_dias($hoy, -30), $hoy]
        );
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\BaseDatos;
use App\Core\ErrorUsuario;
use App\Core\Modelo;

final class Servicio extends Modelo
{
    protected const TABLA = 'servicios_miretoque';
    /** Cuántos servicios caben en una sola cita. */
    public const MAX_POR_CITA = 6;
    /** En este orden se muestran a las clientas. */
    public const CATEGORIAS = ['unas' => 'Uñas', 'cabello' => 'Cabello', 'color' => 'Color y tratamientos', 'pestanas' => 'Pestañas y cejas',
        'maquillaje' => 'Maquillaje', 'depilacion' => 'Depilación', 'facial' => 'Facial y spa', 'otros' => 'Otros'];

    public static function lista(int $salonId, bool $soloActivos = false): array
    {
        return BaseDatos::todas('SELECT * FROM servicios_miretoque WHERE salon_id = ?' . ($soloActivos ? ' AND activo = 1' : '') . ' ORDER BY id', [$salonId]);
    }

    /** Los mismos servicios, agrupados: [categoria => [servicio, ...]], sin categorías vacías. */
    public static function porCategoria(array $servicios): array
    {
        $grupos = array_fill_keys(array_keys(self::CATEGORIAS), []);
        foreach ($servicios as $s) {
            $grupos[isset($grupos[$s['categoria']]) ? $s['categoria'] : 'otros'][] = $s;
        }
        return array_filter($grupos);
    }

    /** Los servicios elegidos para una cita, en el orden en que se eligieron. */
    public static function elegidos(int $salonId, array $ids): array
    {
        $todos = array_column(self::lista($salonId, true), null, 'id');
        return array_map(fn ($id) => $todos[$id] ?? throw new ErrorUsuario('Uno de esos servicios ya no está disponible. Elige de nuevo.'), $ids);
    }
}

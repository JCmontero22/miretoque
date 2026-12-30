<?php
// Carga salones inventadas para probar en tu computador: php bin/ejemplo.php
declare(strict_types=1);

use App\Models\Salon;
use App\Models\Profesional;
use App\Models\Cita;
use App\Models\Pago;
use App\Models\Servicio;
use App\Models\Usuario;
use App\Services\Agenda;
use App\Services\Suscripcion;

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/app/arranque.php';
if (App\Core\BaseDatos::valor('SELECT COUNT(*) FROM salones_miretoque')) {
    exit("Ya hay salones registradas: no se cargó nada.\n");
}
$hoy = Suscripcion::hoy();
// Servicios: categoría, nombre, precio, ¿"desde"?, minutos, descripción.
$unas = [['unas', 'Manicure tradicional', 25000, 0, 45, 'Limado, cutícula y esmalte'], ['unas', 'Manicure semipermanente', 50000, 0, 75, 'Dura hasta tres semanas'], ['unas', 'Uñas acrílicas', 110000, 1, 150, 'Con diseño a tu gusto'], ['unas', 'Pedicure spa', 45000, 0, 60, 'Exfoliación e hidratación']];
$cabello = [['cabello', 'Corte y cepillado', 55000, 1, 60, 'Lavado incluido'], ['cabello', 'Cepillado', 30000, 1, 45, ''], ['color', 'Balayage', 280000, 1, 240, 'Incluye matiz e hidratación'], ['color', 'Keratina', 180000, 1, 180, '']];
$mirada = [['pestanas', 'Diseño de cejas', 25000, 0, 30, 'Con hilo o cera'], ['pestanas', 'Lifting de pestañas', 75000, 0, 60, '']];
// Nombre, zona, dirección, teléfono, color, días que le quedan, ¿ha pagado?, descripción, servicios, equipo (nombre, especialidad, servicios que hace o null).
$lista = [
    ['Rosa Coral', 'Chapinero, Bogotá', 'Calle 63 # 9-24', '555 0142', '#b8607c', 17, 1, 'Uñas, cabello y cejas en un solo lugar, con cita y sin afanes.', [...$unas, ...$cabello, ...$mirada],
        [['Valentina Rojas', 'Uñas acrílicas y semipermanente', [0, 1, 2, 3, 8]], ['Paola Méndez', 'Balayage y corte', [4, 5, 6, 7]], ['Diana Suárez', 'Uñas y cejas', [0, 1, 3, 8, 9]]]],
    ['Casa Esmalte', 'Laureles, Medellín', 'Carrera 76 # 34-10', '555 0177', '#8c4a5e', -2, 1, 'Spa de manos y pies.', $unas, [['Marcela Gil', '', null], ['Luisa Cano', 'Pedicure spa', null]]],
    ['Melena Estudio', 'Granada, Cali', 'Avenida 9 # 14-32', '', '#84699a', 9, 0, 'Color, corte y tratamientos.', $cabello, [['Sara Ibáñez', 'Colorista', null], ['Juliana Mora', 'Corte y cepillado', [0, 1]]]],
    ['Mirada Studio', 'Cabecera, Bucaramanga', '', '', '#56786f', -20, 1, '', $mirada, [['Ángela Ruiz', '', null]]],
];
foreach ($lista as $n => [$nombre, $ciudad, $dir, $tel, $color, $dias, $pago, $descripcion, $catalogo, $equipo]) {
    $slug = Salon::slugLibre($nombre);
    $id = Salon::crear(['nombre' => $nombre, 'slug' => $slug, 'ciudad' => $ciudad, 'direccion' => $dir, 'telefono' => $tel, 'color' => $color,
        'descripcion' => $descripcion, 'pagado_hasta' => sumar_dias($hoy, $dias), 'ha_pagado' => $pago, 'creada_en' => sumar_dias($hoy, -60)]);
    Salon::guardarHorario($id, null, array_fill(1, 6, ['abre' => 540, 'cierra' => 1140, 'descanso_inicio' => null, 'descanso_fin' => null]));
    Usuario::crear(['salon_id' => $id, 'correo' => "$slug@example.com", 'clave' => password_hash('ejemplo-123', PASSWORD_BCRYPT)]);
    $servicios = array_map(fn ($s) => Servicio::crear(['salon_id' => $id, 'categoria' => $s[0], 'nombre' => $s[1], 'precio' => $s[2], 'precio_desde' => $s[3], 'duracion' => $s[4], 'descripcion' => $s[5]]), $catalogo);
    foreach ($equipo as [$quien, $especialidad, $hace]) {
        $pid = Profesional::crear(['salon_id' => $id, 'nombre' => $quien, 'especialidad' => $especialidad, 'todos_servicios' => (int) ($hace === null)]);
        Profesional::guardarServicios($pid, array_map(fn ($i) => $servicios[$i], $hace ?? []));
    }
    if ($n === 0) {
        $agenda = new Agenda();
        $b = Salon::buscar($id);
        foreach ([['Natalia Vera', [1, 3]], ['Carolina Rey', [4]], ['Andrea Cano', [2]], ['Mónica Ortiz', [0, 8]], ['Laura Peña', [6]], ['Isabel Luna', [9]]] as $i => [$clienta, $quiere]) {
            foreach ([0, 1, 2, 3] as $d) {
                $fecha = sumar_dias($hoy, $d);
                $ids = array_map(fn ($k) => $servicios[$k], $quiere);
                $horas = $agenda->horas($b, $ids, null, $fecha);
                if ($horas) {
                    $agenda->reservar($b, $ids, null, $fecha, $horas[($i * 7 + $d * 3) % count($horas)], ['cliente' => $clienta, 'telefono' => "555 01$i$d"]);
                }
            }
        }
    }
}
App\Models\Ajuste::guardar(['como_pagar' => 'Nequi 300 000 0000, a nombre de ' . marca() . '.']);
echo "Listo. Entra con rosa-coral@example.com y la clave ejemplo-123\n";

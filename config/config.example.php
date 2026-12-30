<?php
// install.php crea config.php por ti. Si prefieres hacerlo a mano, copia este archivo como config.php,
// pon tus datos y abre install.php para crear las tablas.
return [
    'marca' => 'Miretoque', // nombre de la página: cámbialo aquí y cambia en todas partes
    'url' => 'https://miretoque.com', // sin barra al final
    'db' => [
        'host' => 'localhost',
        'nombre' => 'salones',
        'usuario' => 'salones',
        'clave' => '',
    ],
    // Tu cuenta de administrador. La clave debe tener al menos 12 caracteres.
    'admin' => ['correo' => '', 'clave' => ''],
    // Remitente de los correos para recuperar la contraseña. Créalo en tu hosting.
    'correo_desde' => 'no-responder@miretoque.com',
    'mostrar_errores' => false, // true solo en tu computador
];

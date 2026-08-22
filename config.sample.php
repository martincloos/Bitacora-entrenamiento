<?php
/**
 * Copiá este archivo como config.php y completá tus datos reales.
 * config.php NO se sube a git (está en .gitignore) para no exponer contraseñas ni tokens.
 */
return [
    // Nombre del atleta, se muestra en el título de la app.
    'athlete_name' => 'Nombre del Atleta',

    // Foto de perfil (círculo) y de portada (banner ancho arriba de todo).
    // Subí las imágenes a la carpeta assets/ y poné acá la ruta relativa.
    // Si las dejás en null, se muestra un avatar con las iniciales del nombre.
    'profile_photo' => null, // ej: 'assets/perfil.jpg'
    'cover_photo' => null,   // ej: 'assets/portada.jpg'

    // Zona horaria para que "hoy" y las fechas sean correctas.
    'timezone' => 'America/Argentina/Buenos_Aires',

    // Conexión a base de datos.
    // Opción A (recomendada en Hostinger): MySQL. Creá la base y el usuario desde hPanel.
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=TU_BASE;charset=utf8mb4',
        'user' => 'TU_USUARIO_MYSQL',
        'pass' => 'TU_PASSWORD_MYSQL',
    ],
    // Opción B (si tu plan no permite crear una base MySQL): SQLite, un solo archivo.
    // Comentá el bloque 'db' de arriba y descomentá este. Asegurate que la carpeta data/
    // tenga permisos de escritura (755 o 775) en el hosting.
    // 'db' => [
    //     'dsn'  => 'sqlite:' . __DIR__ . '/data/bitacora.sqlite',
    //     'user' => null,
    //     'pass' => null,
    // ],

    // Tokens secretos para los links privados. Usá cadenas largas y random.
    // Podés generar una nueva con: php -r "echo bin2hex(random_bytes(16));"
    'tokens' => [
        // Este link lo usa el atleta para cargar sus datos día a día.
        'editor' => 'CAMBIAR-ESTE-TOKEN-DEL-ATLETA',

        // Estos links son de solo lectura: para vos, el preparador físico,
        // el coach en Europa, la familia, etc. Podés agregar tantos como quieras.
        'viewers' => [
            'CAMBIAR-TOKEN-VIEWER-1',
            'CAMBIAR-TOKEN-VIEWER-2',
        ],
    ],
];

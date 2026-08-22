# Bitácora de entrenamiento

Web app súper simple para que un atleta cargue día a día lo que va haciendo
(peso, comidas, gimnasio, entrenamiento en agua, sueño, notas) y que su
entrenador, preparador físico, coach en Europa y familia puedan verlo con un
link de solo lectura. Sin login, sin frameworks: son archivos PHP que corren
en cualquier hosting compartido (pensado para Hostinger) con MySQL.

## Cómo funciona

- **Un link para cargar datos** (rol "editor"): `index.php?t=TOKEN_ATLETA`.
  Es el que usa el chico desde el celular. Elige qué actividad cargar
  tocando una tarjeta (Peso, Comida, Gimnasio, Agua, Sueño, Nota), completa
  2-3 campos y listo. Los campos numéricos abren el teclado numérico del
  celular y aceptan tanto coma como punto para los decimales.
- **Uno o más links de solo lectura** (rol "viewer"):
  `index.php?t=TOKEN_VIEWER` (redirige directo a la vista semanal). Se los
  compartís vos al preparador físico, al coach en Europa, a la familia, etc.
  No pueden cargar ni borrar nada.
- **Vista semanal** (`week.php`): resumen de la semana (sesiones de gimnasio,
  minutos en el agua, % de comidas cumplidas, promedio de sueño), progreso
  de peso con un gráfico simple, y el detalle día por día — incluye fines de
  semana. Tiene botón de "Imprimir / Guardar PDF" para mandarlo por WhatsApp
  o mail.
- Los datos se guardan en una base de datos (MySQL o SQLite). No hace falta
  ninguna tabla creada a mano: la app crea la tabla sola la primera vez que
  se usa.
- **Fotos de comida**: al cargar una comida, el botón "Sacar foto" abre
  directo la cámara del celular. Antes de guardar se puede repetir la foto
  las veces que haga falta. Las fotos se guardan comprimidas (máx. 1600px de
  lado, ~1-2MB o menos) en la carpeta `uploads/` para no ocupar mucho
  espacio del hosting. Si después de guardado ven que la foto quedó mal,
  se borra el registro (ícono de tacho) y se vuelve a cargar.

## Instalación en Hostinger

1. **Base de datos**: en hPanel → Bases de datos → MySQL, creá una base y un
   usuario con contraseña, anotá el nombre de la base, usuario y contraseña.
   (Si tu plan no te deja, se puede usar SQLite, ver más abajo).
2. **Subir archivos**: subí todo el contenido de esta carpeta por
   Administrador de archivos o FTP a `public_html/` (o a una subcarpeta si
   querés que viva en `tudominio.com/bitacora/`).
3. **Configurar**: copiá `config.sample.php` como `config.php` (en el mismo
   lugar) y completá:
   - `athlete_name`: el nombre del chico.
   - `profile_photo` / `cover_photo` (opcional): subí las fotos a la carpeta
     `assets/` y poné ahí el nombre del archivo, ej: `'assets/perfil.jpg'`.
     Si las dejás en `null`, se muestra un círculo con las iniciales del
     nombre en su lugar.
   - `db`: el DSN de MySQL con los datos del paso 1.
   - `tokens.editor`: un texto largo y random (por ejemplo generado con
     `php -r "echo bin2hex(random_bytes(16));"` desde tu compu, o cualquier
     generador de contraseñas largas). Este va a ser el link del atleta.
   - `tokens.viewers`: una lista de tokens igual de largos, uno por cada
     link de solo lectura que quieras repartir (podés poner uno solo y
     compartirlo a todos, o uno distinto por persona).
4. **Permisos**: la carpeta `uploads/` necesita permisos de escritura (755 o
   775) para que se puedan guardar las fotos de comida. Si vas a usar SQLite
   en vez de MySQL, la carpeta `data/` necesita lo mismo.
5. Listo. Compartile al atleta el link:
   `https://tudominio.com/index.php?t=SU_TOKEN`
   y a los entrenadores/familia:
   `https://tudominio.com/index.php?t=TOKEN_DE_SOLO_LECTURA`

`config.php` no se sube a git (está en `.gitignore`) porque tiene contraseñas
y los tokens secretos — se crea una sola vez directo en el servidor.

## Seguridad de los links

No hay usuario/contraseña: el acceso es por posesión del link (como un
Google Doc compartido "cualquiera con el link"). Por eso:

- Usá tokens largos y random (16+ caracteres), no algo como `123`.
- No publiques el link del atleta (el que permite cargar/borrar) en ningún
  lado público.
- Si un link se filtra, cambiá el token correspondiente en `config.php` y
  volvé a compartir el nuevo link a quien corresponda.

## Actividades que registra

| Actividad | Campos |
|---|---|
| Peso | Kilos (una vez por día) |
| Comida (Desayuno / Almuerzo / Merienda / Cena / Comida extra) | Se elige cuál desde un desplegable, después Sí/No + foto opcional (abre la cámara) + suplementos (creatina, vitaminas, etc.) + nota. Las principales son una vez por día, "Comida extra" se puede cargar varias veces |
| Gimnasio | ¿Entrenaste hoy? Si es que no, pide el motivo. Si es que sí: duración, calorías, sensación, notas (una vez por día) |
| Entrenamiento en agua | ¿Navegaste hoy? Si es que no, pide el motivo. Si es que sí: duración, viento, viradas/trasluchadas, sensación, link al archivo GPS, notas (una vez por día) |
| Sueño | Horas, calidad (una vez por día) |
| Actividad extra (Nadar / Elongar / Yoga / Otra) | Nadar: calorías, metros, link. Elongar y Yoga: tiempo. Otra: tiempo, link, nombre de la actividad. Se puede cargar más de una por día |
| Cansancio | Nivel general del día del 1 (poco cansado) al 10 (exhausto), con control deslizable (una vez por día) |
| Nota libre | Texto libre |

Cada registro guarda también la hora exacta en la que se cargó (no solo el
día), para poder ver a qué hora reporta el atleta cada cosa.

## Ideas para más adelante (no incluidas en esta primera versión)

- Cuenta regresiva / objetivo de peso a alcanzar.
- Notificación (WhatsApp/email) automática si el atleta no cargó nada en el
  día.
- Múltiples atletas en la misma instalación (hoy es una bitácora por
  instalación/atleta).
- Subida directa del archivo `.fit`/`.gpx` en vez de pegar un link.

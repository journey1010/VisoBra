# Visor de Obras

<p>
  <img src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white" alt="PHP 8.3">
  <img src="https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white" alt="Laravel 11">
  <img src="https://img.shields.io/badge/Horizon-5-FF2D20?logo=laravel&logoColor=white" alt="Horizon 5">
  <img src="https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white" alt="MySQL 8">
  <img src="https://img.shields.io/badge/Redis-DC382D?logo=redis&logoColor=white" alt="Redis">
  <img src="https://img.shields.io/badge/licencia-MIT-green" alt="Licencia MIT">
</p>

Visor de Obras recopila de forma automática las obras de infraestructura ejecutadas por el Gobierno Nacional, el Gobierno Regional de Loreto y las municipalidades de la región, y las unifica en un solo lugar.

Está pensado para dos públicos:

- **Funcionarios del gobierno**, que necesitan consultar y dar seguimiento a obras.
- **Ciudadanos**, que requieren información sobre obras en su zona.

Sitio en producción: <https://visobra.regionloreto.gob.pe>

## Cómo funciona

Los datos provienen de los servicios públicos del Ministerio de Economía y Finanzas (MEF) y de la cartografía del Ministerio de Economía (MINECO). El sistema consume estas fuentes de forma programada, normaliza los campos y los guarda en MySQL.

| Fuente | Qué aporta | Frecuencia |
|---|---|---|
| Consulta avanzada de inversiones (MEF, Invierte.pe) | Listado de proyectos de inversión de Loreto: código SNIP, código único, montos, situación, responsables, avance presupuestal | Semanal (búsqueda de obras nuevas) |
| Detalle SSI (MEF) | Ficha detallada de cada obra: programa, función, costo actualizado, devengados, fechas | Semanal (actualización de obras activas) |
| Contrataciones SEACE (MEF) | Procesos de contratación, contratistas, montos y enlaces a contratos | Semanal |
| Reporte de fotos F12B (MEF) | Hasta cuatro fotografías por obra | Semanal |
| Reporte Excel SSI (MEF) | Archivo Excel con el universo de obras del departamento | Semanal |
| Geoportal de cartografía PIP (MINECO) | Ubicación geográfica (departamento, provincia, distrito, coordenadas) | Bajo demanda |

Las consultas a las fuentes se hacen en colas de trabajo. Cada respuesta se valida contra las claves esperadas antes de guardar, para detectar cambios de formato en el origen.

## Stack tecnológico

- PHP 8.3
- Laravel (framework base)
- MySQL: base de datos principal
- Redis: colas y tareas programadas
- Laravel Horizon: monitoreo de colas
- Spatie Simple Excel: lectura de archivos Excel

## Requisitos

- PHP 8.3 o superior, con las extensiones habituales de Laravel
- Composer
- MySQL 8
- Redis
- Node.js y npm (si se compilan assets)

## Instalación local

```bash
git clone <url-del-repositorio> visobra
cd visobra

composer install
cp .env.example .env
php artisan key:generate
```

Configura en `.env` la conexión a MySQL y Redis:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=visobra
DB_USERNAME=usuario
DB_PASSWORD=clave

QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

SCRAPING_SUPPORT_EMAIL=soporteapps@regionloreto.gob.pe
```

Luego ejecuta:

```bash
php artisan migrate
php artisan horizon
```

Horizon queda atendiendo las colas. En otra terminal, o en producción mediante supervisor o systemd, debe correr el planificador de tareas.

## Tareas programadas

El planificador está definido en `routes/console.php`. Todas las tareas usan la zona horaria `America/Lima`.

| Comando | Programación | Descripción |
|---|---|---|
| `app:search-new-obras` | Semanal | Busca obras nuevas en el MEF y las agrega a la base de datos |
| `app:update-obra` | Lunes 01:00 | Actualiza las obras con estado de inversión activo |
| `app:update-contrataciones` | Lunes 01:00 | Actualiza las contrataciones |
| `app:update-fotos` | Lunes 01:00 | Actualiza las fotos de las obras |
| `app:clean-logs` | Miércoles 01:00 | Elimina registros de logs antiguos |
| `app:process-excel` | Jueves 01:00 | Procesa el archivo Excel de obras |
| `app:process-ofi-mef` | Jueves 04:00 | Procesa los datos de detalle SSI |
| `horizon:snapshot` | Cada 5 minutos | Registra métricas de Horizon |

Para que el planificador se ejecute, agrega al cron del servidor:

```cron
* * * * * cd /ruta/a/visobra && php artisan schedule:run >> /dev/null 2>&1
```

### Ejecución manual

```bash
php artisan app:search-new-obras
php artisan app:update-obra
php artisan app:update-contrataciones
php artisan app:update-fotos
php artisan app:process-excel
php artisan app:process-ofi-mef
php artisan app:reloadGeobra
php artisan app:contrataciones {snip}
```

## Estructura del código

El scraping sigue una arquitectura por capas en `app/Scraping/`:

- `Domain/`: definición de las fuentes (`Sources.php`), mapeo de campos y validación de respuestas.
- `Application/`: casos de uso (descubrir obras nuevas, sincronizar contrataciones y fotos, etc.) y sus puertos (interfaces).
- `Infrastructure/`: implementaciones concretas (cliente HTTP, repositorios Eloquent, lector de Excel, reporte de fallos por correo).

Los trabajos en cola están en `app/Jobs/` y los comandos en `app/Console/Commands/`.

Si una fuente cambia su formato o deja de responder, el fallo se registra y se notifica por correo a la dirección configurada en `SCRAPING_SUPPORT_EMAIL`.

## Pruebas

```bash
php artisan test
```

## Licencia

Este proyecto está construido sobre Laravel, que es software libre bajo la [licencia MIT](https://opensource.org/licenses/MIT).

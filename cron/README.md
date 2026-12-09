# Ejecución de Jobs y Tareas Cron en Hosting - MeruPOS

Sistema de trabajos y tareas asíncronas / programadas mediante la clase `libs/jobs/Jobs.php`, la tabla `jobs` en base de datos (`database/01_base.sql`) y el ejecutor `cron/index.php`.

## 1. ¿Cómo Funciona?

El sistema admite tres formas de ejecución según tus necesidades:

1. **Modo Worker Continuo (Ideal para Desarrollo Local en PiruWamp / Windows)**:
   Mantiene el script escuchando la cola de forma permanente en la terminal, procesando trabajos al instante a medida que se encolan.
   ```bash
   php cron/index.php --watch
   ```
   También puedes ajustar el intervalo de sondeo (en segundos):
   ```bash
   php cron/index.php --watch --sleep=2
   ```

2. **Ejecución Directa de un Job Específico** (Para tareas recurrentes programadas en cPanel/hosting):
   Ejecuta directamente la lógica del job indicado (ejemplo: enviar comprobantes a SUNAT).

3. **Procesamiento Puntual de Cola de Jobs (Hosting Crontab)**:
   Procesa un lote de trabajos pendientes en segundo plano registrados en la tabla `jobs`.

## 2. Configuración en el Hosting (cPanel / Crontab)

En el panel de tu hosting (cPanel -> Trabajos de Cron o terminal Linux con `crontab -e`):

### Opción A: Ejecutar el Job de SUNAT cada 5 minutos
```bash
*/5 * * * * php /home/usuario/public_html/cron/index.php --job=sunat_pending >/dev/null 2>&1
```

O utilizando directamente el script CLI:
```bash
*/5 * * * * php /home/usuario/public_html/cli/cron-sunat-pending.php >/dev/null 2>&1
```

### Opción B: Procesar la cola general de Jobs cada minuto
```bash
* * * * * php /home/usuario/public_html/cron/index.php >/dev/null 2>&1
```

## 3. Invocación por URL (HTTP / cPanel / Webhook)

Si tu hosting no permite ejecutar PHP por línea de comandos o prefieres usar un servicio cron externo (cron-job.org, EasyCron):

```text
GET https://tudominio.com/cron/index.php?token=merupos_cron_secret_key&job=sunat_pending
```

## 4. Uso en Código PHP (`libs/jobs/Jobs.php`)

### Registrar un nuevo Job
```php
Jobs::register("mi_tarea", function($payload, $connect) {
  // Lógica del trabajo
  return "Resultado exitoso";
});
```

### Despachar a la cola en base de datos
```php
// Se guarda en la tabla `jobs` para ser procesado por el cron
Jobs::dispatch("sunat_pending", ["limit" => 50]);
```

### Ejecutar inmediatamente
```php
$res = Jobs::run("sunat_pending", ["limit" => 50]);
```

### Procesar la cola acumulada
```php
$res = Jobs::work("default", 10);
```

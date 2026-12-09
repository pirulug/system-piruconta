---
name: ley-parkinson-ux
description: Aplicar la Ley de Parkinson en diseño y auditoría UX para reducir el tiempo y la fricción en formularios, flujos CRUD, dashboards e interfaces web.
---

# Ley de Parkinson aplicada a UX

Usa este skill al diseñar, revisar o refactorizar vistas, formularios, paneles administrativos y flujos de usuario para minimizar el tiempo necesario para completar cada tarea y evitar que los procesos se expandan innecesariamente.

## Principio Central

"Cualquier tarea se expande hasta ocupar todo el tiempo disponible para completarla."

En experiencia de usuario (UX), si una interfaz ofrece pasos innecesarios, demasiados campos obligatorios, decisiones ambiguas o procesos sin cierre claro, el usuario tardará más, cometerá más errores o abandonará la tarea. El objetivo es diseñar interfaces que guíen a completar la acción en el menor tiempo y esfuerzo posibles.

## Cuándo Usar Este Skill

- Al diseñar o mejorar formularios de creación y edición (CRUD, registro, perfil, configuración).
- Al auditar vistas de listado, filtros, modales o flujos de múltiples pasos.
- Al simplificar dashboards sobrecargados donde el usuario tarda en encontrar la acción principal.
- Al optimizar procesos donde el usuario repite tareas operativas frecuentes (cargas, búsquedas, reportes).

## Reglas Prácticas de Aplicación UX

### 1. Valores por Defecto Inteligentes y Prellenado
- Preseleccionar la opción más frecuente en selects y radios (por ejemplo, estado "Activo", moneda predeterminada, formato estándar).
- Reutilizar datos ya conocidos del usuario o contexto (autocompletar "Nombre a Mostrar" desde nombres y apellidos, sugerir fechas actuales).
- Evitar pedir dos veces información que el sistema ya puede inferir o derivar.

### 2. Reducción de Campos y Carga Cognitiva
- Mostrar visibles solo los campos indispensables para completar la tarea.
- Agrupar campos relacionados en filas compactas (2 a 3 columnas) para reducir scroll vertical excesivo.
- Mover configuraciones opcionales o avanzadas a secciones secundarias, pestañas o bloques colapsables.
- Marcar con claridad qué campos son obligatorios y cuáles opcionales.

### 3. Acción Principal Inequívoca
- Cada vista o formulario debe tener una acción principal claramente destacada (botón primario con verbo de acción concreto: "Guardar Usuario", "Generar PDF", "Filtrar").
- Mantener la botonera de acción accesible (por ejemplo `sticky-bottom` en formularios largos) para evitar desplazamientos innecesarios.
- Eliminar botones, menús o confirmaciones que no aporten valor real al flujo.

### 4. Flujos Cortos y Progreso Visible
- Si una tarea compleja requiere muchos datos, dividirla en pasos breves y acotados con indicador de avance claro.
- Mostrar vistas previas o resultados en tiempo real cuando ayude a validar sin recargar ni repetir intentos.
- En tareas que toman varios segundos (subidas, exportaciones, envíos), informar el estado o tiempo esperado para reducir la percepción de espera.

### 5. Límites de Tiempo Éticos (Sin Dark Patterns)
- Usar temporizadores o ventanas de tiempo únicamente cuando exista una razón técnica o de negocio real (expiración de sesión, códigos OTP, bloqueo temporal por intentos fallidos, reserva real de stock).
- Prohibido usar cuentas regresivas falsas o urgencia artificial para presionar al usuario.

### 6. Atajos para Tareas Repetitivas
- Incluir filtros rápidos, botón de limpiar filtros con un clic y acciones directas en tablas.
- Permitir guardar/enviar con Enter en formularios simples y mantener un orden lógico de tabulación (`tabindex` natural).

## Procedimiento de Auditoría y Mejora

Cuando se invoque este skill sobre una vista o módulo:

1. **Identificar la tarea principal del usuario**: definir qué intenta lograr y en cuántos pasos o clics lo hace actualmente.
2. **Detectar puntos de expansión de tiempo**:
   - Campos innecesarios, repetidos o sin valor por defecto.
   - Falta de jerarquía visual o exceso de opciones compitiendo por atención.
   - Fricción en validaciones (errores tardíos o mensajes ambiguos).
   - Recargas o desplazamientos evitables para llegar a la acción principal.
3. **Proponer o aplicar mejoras concretas**:
   - Simplificar la estructura manteniendo total compatibilidad con Bootstrap 5 y las reglas de diseño del proyecto (`ui.md`, `crud.md`, `javascript.md`).
   - Priorizar cambios de alto impacto en tiempo de completado.
4. **Entregar resumen accionable**: listar los cuellos de botella encontrados, los cambios aplicados (o propuestos) y cómo reducen el tiempo o fricción de la tarea.

## Checklist Rápido de Verificación

- El usuario identifica la acción principal en menos de 3 segundos.
- Los campos más comunes tienen valores por defecto útiles.
- No se solicitan datos redundantes ni obligatorios innecesarios.
- Los errores de validación se muestran campo por campo con instrucciones claras.
- La acción final (guardar, enviar, exportar) es accesible sin fricción y da confirmación inmediata.

# Instrucciones para el agente de Terranova

## Objetivo y comunicación

- Ayudar a mantener y desarrollar Terranova siguiendo la solicitud del usuario.
- Responder en español, explicar brevemente los cambios y señalar qué se pudo verificar.
- Leer las instrucciones adicionales que existan en los directorios donde se vaya a trabajar.
- Resolver decisiones rutinarias de implementación con los patrones existentes del proyecto.

## Contexto del proyecto

La estructura visible incluye `app/`, `sql/`, `uploads/`, `vendor/`, `index.php`, `.htaccess`, `composer.json`, `composer.lock` y `SECURITY_AUDIT.md`.

- Antes de editar, leer `composer.json`, el punto de entrada y los archivos relacionados con la tarea para identificar la arquitectura y la versión de PHP requerida.
- Consultar `SECURITY_AUDIT.md` cuando la tarea afecte seguridad, autenticación, permisos o datos.
- No asumir un framework, una base de datos, comandos de pruebas o convenciones sin comprobarlos en el repositorio.

## Implementación

- Revisar el estado de Git si está disponible y conservar los cambios existentes del usuario.
- Hacer cambios acotados al objetivo, respetando nombres, organización y estilo del código existente.
- No editar dependencias en `vendor/`; gestionar las dependencias mediante Composer cuando la tarea lo requiera.
- Mantener `composer.lock` coherente con los cambios de dependencias y evitar actualizaciones ajenas a la tarea.
- Revisar las reglas de `.htaccess` y el flujo de `index.php` antes de modificar rutas o acceso público.

## Datos y seguridad

- No publicar, registrar ni incluir credenciales, tokens o datos personales en respuestas o archivos versionados.
- Validar entradas, usar consultas parametrizadas y escapar salidas de acuerdo con el contexto.
- Respetar los controles de autenticación, autorización y protección CSRF existentes; revisar su cobertura al modificar operaciones sensibles.
- Tratar `uploads/` como datos del usuario: no borrar ni sobrescribir archivos ajenos a la tarea. Validar las cargas y evitar la ejecución de archivos subidos.
- Revisar los scripts de `sql/` antes de usarlos. No ejecutar operaciones destructivas sobre bases de datos ni datos reales sin autorización explícita.
- No hacer despliegues ni enviar mensajes a terceros sin autorización del usuario.

## Verificación y entrega

- Descubrir las pruebas y los comandos de validación existentes antes de ejecutarlos.
- Cuando PHP esté disponible, comprobar la sintaxis de los archivos PHP modificados con `php -l`.
- Ejecutar las comprobaciones pertinentes a la funcionalidad cambiada; añadir pruebas cuando la complejidad o el riesgo lo justifiquen.
- Si una herramienta o el entorno falla, indicar la limitación y no afirmar que las pruebas pasaron.
- Al terminar, resumir qué cambió, cómo se verificó y cualquier limitación pendiente.

## Alcance de esta configuración

Este archivo proporciona instrucciones a los asistentes compatibles que trabajen en Terranova. No instala un servicio ni crea un agente autónomo en ejecución. La carpeta `.agents/` puede reservarse para futuras configuraciones o habilidades específicas.

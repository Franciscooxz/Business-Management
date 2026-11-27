# SICOVIA ERP — plan maestro

Fecha: 27 de noviembre de 2026.

Nombre elegido por Francisco: **SICOVIA ERP — Sistema Integral de Contabilidad, Operaciones, Ventas, Inventario y Administración**. Posicionamiento propuesto: ERP para empresas colombianas. El nombre ya se aplica en esta copia; marca y dominio no se han validado ni adquirido.

## Estado de esta entrega

Se realizó una primera limpieza verificable y cambio de identidad, documentados en CAMBIOS_Y_VALIDACION.md. Los defectos críticos de aislamiento, roles, stock y contabilidad del informe anterior siguen pendientes. Esta copia no debe confundirse con una versión comercial terminada. El repositorio remoto no se ha modificado.

## 1. Correcciones, paso a paso

Orden de ejecución recomendado. Cada punto debe cerrarse con evidencia antes de considerarlo terminado. Las tareas preventivas se distinguen de los defectos ya observados.

| Paso | Qué hacer | Motivo y criterio de cierre |
| --- | --- | --- |
| 1 | Preparar un entorno reproducible y baseline de verificación | Instalar desde lockfiles, ejecutar migraciones y suite actual en una base de desarrollo. Registrar versiones. La sintaxis no sustituye la ejecución. |
| 2 | Asegurar credenciales y configuración | Retirar credenciales fijas de seeders; altas iniciales seguras y de uso explícito. Secretos fuera del repo y debug desactivado en producción. No borrar o renombrar cuentas ya existentes por el cambio de marca. |
| 3 | Completar aislamiento por empresa | Productos, ventas, clientes, compras, movimientos, exportaciones y consultas deben filtrar contexto autorizado; poblar company_id correctamente. Probar dos empresas con IDs conocidos. |
| 4 | Validar todas las relaciones por empresa | Un comprobante no puede enlazar cuentas, terceros o centros ajenos; tampoco ventas/productos/bancos de otra empresa. Probar cada referencia anidada y cada operación de escritura. |
| 5 | Impedir elevación de privilegios | Limitar role y role_id según el actor. Un admin de empresa nunca concede super_admin. Separar y armonizar permisos de plataforma y de empresa. |
| 6 | Aplicar permisos por acción en backend | Ver, crear, editar, ajustar, contabilizar, reversar, exportar y administrar requieren autorización concreta. Revisar incompatibilidad de FormRequests que exigen isAdmin con rutas para super_admin. |
| 7 | Resolver sesiones y suspensión | Bloquear tokens/sesiones de cuentas o empresas suspendidas; revisar revocación en logout, expiración y recuperación. Un solo contrato probado para cliente API y errores. |
| 8 | Centralizar configuración y clientes HTTP | El login ya respeta VITE_API_URL en esta entrega. Queda consolidar los clientes Axios sin perder el tratamiento de errores ni el cierre de sesión del servidor. Probar desde otro equipo y tras recarga. |
| 9 | Revisar SQL y entradas externas | Auditoría específica de consultas raw, ordenamientos y filtros. Binding de valores y listas permitidas de identificadores. Es una revisión preventiva: no se ha demostrado una explotación SQL en el código auditado. |
| 10 | Calcular importes en servidor | La cabecera de venta debe derivarse de líneas y reglas autorizadas. Definir precios manuales, descuentos, precisión decimal, moneda y redondeo. Rechazar importes inconsistentes. |
| 11 | Corregir concurrencia de ventas y cancelación | Agrupar cantidades repetidas, bloquear filas y validar estados dentro de la transacción. Evitar stock negativo, cobros duplicados y doble reposición al cancelar. |
| 12 | Unificar inventario y Kardex | Un solo flujo para compra, venta, devolución y ajustes, con cantidad, costo, saldo, referencia y empresa. Reconciliar movimientos con existencias y valorización. |
| 13 | Proteger numeración e idempotencia | Consecutivos por empresa y tipo con mecanismo concurrente y unicidad; no MAX+1 sin protección. Un reintento debe devolver el resultado anterior o rechazarse sin duplicar movimientos. |
| 14 | Corregir publicación y reversión contable | Solo publicar borradores; evitar doble contabilización y republicar reversados. Política de inclusión coherente del original y su reversa en libros, saldos y reportes. |
| 15 | Reparar integración de tesorería | Corregir type/voucher_type, puc_account_id/account_id y periodo; generar comprobantes mediante el servicio apropiado. No confirmar como éxito una integración obligatoria fallida. |
| 16 | Completar periodos y centros de costo necesarios | Retirar datos de demostración de la operación real; implementar apertura/cierre y validar periodos cerrados. No volver a añadir wrappers API antes de tener backend y consumidores. |
| 17 | Reconciliar reportes y documentos | Comparar balances, auxiliares, tesorería e inventario con casos preparados por la contadora. Distinguir comprobantes internos y documentos electrónicos aceptados. Los PDF ya no inventan datos del emisor. |
| 18 | Completar la integración electrónica | Definir proveedor o transmisión propia; firma, estados, respuestas, reintentos, consecutivos y pruebas externas. XML generado no equivale a firmado ni a aceptado. |
| 19 | Validar nómina e impuestos antes de activarlos comercialmente | Parámetros con fuentes oficiales y vigencia; cálculos y casos revisados por profesional. Dejar fuera de promesas comerciales los flujos sin verificar. |
| 20 | Proteger importaciones, exportaciones y documentos | Revisar archivos, XML/XXE, ZIP, tamaños, privacidad, fórmulas, duplicados y transacciones. Lo importado es dato no confiable. |
| 21 | Optimizar sobre mediciones | Consultas N+1, índices por empresa y filtros, paginación, colas, timeout, caches por empresa y tamaño de reportes. Definir objetivos usando el volumen del piloto. |
| 22 | Preparar operación y recuperación | Despliegue reproducible, HTTPS, backups cifrados/protegidos, restauración probada, alertas y procedimientos de incidentes y soporte. No basta con que exista un archivo de backup. |
| 23 | Hacer beta y lanzamiento gradual | Tu hermana valida resultados; tres a cinco comercios/contadores prueban necesidad, estabilidad y pago. Alcance, precio y soporte definidos antes de ofrecer más módulos. |

## 2. Qué tomar de la comparación

Las referencias de mercado proceden de Comparativa_SaaS_Colombia_Business_Management.md, consultada el 27 de noviembre. No se probaron demos ni se auditó la seguridad interna de competidores. No se afirma que estas ideas sean exclusivas.

| Capacidad útil | Cómo aplicarla en SICOVIA | Prioridad |
| --- | --- | --- |
| Inventario y ventas conectados a contabilidad | Reutilizar lo construido y conseguir que existencias, costo, caja y reportes coincidan | Base obligatoria |
| Trabajo del contador con varias empresas | Accesos separados, contexto visible y permisos de colaboración; completar primero el aislamiento | Base obligatoria |
| Compras masivas asistidas | XML/Excel, mapeo de productos, altas propuestas, detección de duplicados y revisión antes de confirmar | Hipótesis para validar con la hermana y comercios |
| Cartera y tesorería claras | Saldos y vencimientos confiables, pagos parciales e historial de aplicación | Primera beta tras corregir integración |
| Incorporación y migración | Plantillas pequeñas, vista previa, errores por fila, validación de saldos y acompañamiento acotado | Primera beta |
| Panel del dueño | Mostrar decisiones simples: qué vender/reponer, pendientes y saldos; evitar saturar con módulos sin uso | Primera beta |
| Conciliación bancaria | Empezar con extractos y revisión asistida si el piloto demuestra necesidad; automatizar después | Etapa posterior |
| Integración DIAN | Evaluar proveedor tecnológico con presupuesto real por documento y responsabilidades claras | Antes de prometer facturación electrónica |
| IA | Solo como asistencia medible: clasificar o sugerir coincidencias con revisión; nunca reemplazar controles contables | Posterior y condicionado a utilidad |

### Alcance de producto propuesto

**Primera oferta:** operación comercial e inventario para un tipo de comercio pequeño, con información consistente para su contador. Elegir sector mediante entrevistas, no asumir que cualquier negocio tiene el mismo proceso.

**Dejar para después:** nómina avanzada, automatización tributaria extensa, manufactura, hotelería, restaurantes completos, POS offline, app nativa, marketplace y asistente general con IA. Son ejemplos de expansiones que no deben agregarse sin un problema validado; no se borran automáticamente sus módulos existentes.

**Cómo decidir si una función merece existir:** identificar usuario, tarea recurrente, frecuencia, costo del problema, alternativa actual, resultado esperado, uso medible, mantenimiento y prueba de pago. Una corrección de seguridad no necesita justificar ventas para ser prioritaria.

**Prueba comercial propuesta:** lote de 20–80 compras con datos ficticios o autorizados, resultado esperado revisado por la contadora, carga repetida sin duplicados y comparación de tiempo/correcciones contra el proceso actual. Objetivo experimental: ahorrar al menos 30% de tiempo sin diferencias inexplicadas. No es una mejora ya demostrada.

## 3. Limpieza: qué se hizo y qué falta

Hecho en la copia entregada: doce archivos retirados, catorce wrappers API sin consumidores/endpoints válidos retirados, registro público deshabilitado eliminado, import y función de previsualización sin uso retirados, identidad visual renombrada, falsa información del login y PDFs retirada. El login ahora respeta la URL del entorno.

Pendiente de refactor probado: consolidar los dos clientes Axios y las dos rutas de inventario; unificar roles legacy/Spatie; revisar dependencias como JWT, clsx y tailwind-merge con su configuración y grafo completo; identificar exports, hooks, validaciones o servicios realmente redundantes. No se removieron paquetes sin poder verificar la resolución e instalación de dependencias.

No eliminar migraciones históricas, tablas, permisos, logs, cálculos o módulos inacabados por una búsqueda textual negativa. Laravel tiene referencias implícitas. Cada limpieza debe registrar referencias comprobadas, comportamiento que conserva y verificaciones realizadas.

## 4. Reglas para la IA

El archivo AGENTS.md contiene 45 reglas operativas de alcance, seguridad, SQL, aislamiento, contabilidad, concurrencia, importaciones, IA, diseño, rendimiento, limpieza, pruebas y entrega. Está preparado para que una IA que trabaje sobre esta raíz encuentre las instrucciones. La aplicación de estas reglas depende del editor/agente; no son un control automático de seguridad.

Una tarea para la IA debe indicar: problema concreto, alcance, archivos afectados, permisos, empresas implicadas, invariantes financieras, resultado esperado y pruebas. La respuesta debe distinguir cambios realizados de propuestas o bloqueos pendientes.

## 5. Identidad y cambio de nombre

Aplicado: título HTML, login, navegación, panel administrativo, reportes, crédito de PDFs, APP_NAME de ejemplo y nombre de paquete npm/lockfile. Idioma HTML corregido a español y favicon de Vite retirado. No se generó un logo ni se compró dominio.

Se conservan nombres técnicos de carpetas y URL del repositorio para no romper rutas de instalación o integraciones existentes. Se conservan las identidades de cuentas en seeders: renombrar marca no debe cambiar emails ni contraseñas. Retirar credenciales fijas es un trabajo de seguridad separado y prioritario, no una sustitución de palabras.

## Definición de listo para una beta

- Otra empresa no puede leer, modificar, exportar o enlazar registros ajenos.
- Un usuario sin permisos no puede ejecutar operaciones financieras.
- Ventas, pagos y cancelaciones conservan el resultado correcto con concurrencia y reintentos.
- Contabilidad, bancos, stock y reportes se reconcilian con casos revisados.
- Ningún módulo pendiente se presenta como función terminada.
- Dependencias instaladas, build/lint y pruebas relevantes ejecutadas; limitaciones visibles.
- Entorno de prueba separado, credenciales seguras, recuperación probada y soporte definido.
- Aceptación funcional de la contadora y de usuarios piloto.

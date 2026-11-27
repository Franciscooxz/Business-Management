# Revisión técnica y de producto de Business-Management

Fecha: 27 de noviembre de 2026. Autor del proyecto: Francisco Javier Díaz Sánchez.

## Dictamen

Hay una base de producto aprovechable y una inversión importante en módulos. Mi evaluación es que hoy se encuentra en desarrollo, con bloqueos para operar como SaaS compartido entre empresas. Antes de comercializarlo priorizaría aislamiento de datos, permisos, coherencia de inventario y exactitud contable. Mantendría Laravel y React; los problemas detectados se pueden corregir dentro de esa arquitectura.

Esta revisión se basa en código, configuración, migraciones y pantallas, no solo en el README. La presencia de un módulo no significa que se haya demostrado su funcionamiento completo. No asigno un porcentaje de avance: faltan pruebas de ejecución y validación contable para hacerlo con fundamento.

## Alcance y evidencia

- Repositorio: https://github.com/Franciscooxz/Business-Management
- Rama revisada: master, descargada como ZIP durante esta sesión. La página mostraba el commit `8924babb35b68740caa4b643f7cd14eea042ffab`.
- Stack declarado en manifiestos: Laravel 12, PHP 8.2+, Sanctum, Spatie Permission, Laravel Excel; React 19, Vite, Zustand, React Router, Tailwind y Recharts.
- Se revisaron rutas, autenticación, modelos clave, solicitudes de validación, servicios de ventas, inventario, contabilidad, tesorería y transmisión electrónica; además del enrutamiento y autenticación del frontend y pantallas contables.
- Los hallazgos siguientes provienen de inspección estática. No se enviaron documentos a DIAN, no se hicieron pruebas contra producción y no se modificó el código del repositorio remoto.
- No es una certificación contable, normativa ni una auditoría exhaustiva de penetración. Tampoco incluye aún comparación actual de precios de competidores.

## Qué tiene construido

| Área | Evidencia encontrada | Estado que puedo afirmar |
| --- | --- | --- |
| Comercial | Productos, categorías, clientes, proveedores, órdenes de compra, ventas y POS | Hay pantallas, rutas, modelos y lógica de negocio; requieren corregir aislamiento e integridad |
| Inventario | Stock, movimientos, alertas, Kardex y costeo | Existe un servicio con bloqueo de filas, pero el POS usa otro flujo |
| Contabilidad | PUC, comprobantes, líneas, periodos, saldos y reversión | Existe motor de comprobantes; hay inconsistencias importantes en reversión e integración |
| Tesorería | Bancos, movimientos, cuentas por cobrar/pagar y pagos | Existe implementación; la generación de comprobantes usa campos incompatibles |
| Facturación electrónica | Resoluciones, facturas, CUFE, generación XML y llamadas SOAP | Implementación parcial; la firma está pendiente y se marca como firmado un XML generado |
| Nómina e impuestos | Empleados, periodos, ajustes, conceptos, retenciones y declaraciones | Hay código de backend y frontend; cálculos y exactitud normativa no validados en esta revisión |
| Reportes | Balance de prueba, balance general, resultados, auxiliares e indicadores | Existen servicios; se detectó una inconsistencia con comprobantes reversados |
| Administración SaaS | Empresas, usuarios, roles, permisos y auditoría | Base presente; aislamiento y autorización incompletos |
| Periodos y centros de costo | Páginas y modelos | Las páginas revisadas muestran datos de ejemplo y avisan que están en desarrollo |

El README está desactualizado: omite buena parte del ERP y todavía menciona un ProductSeeder faltante que el DatabaseSeeder actual ya eliminó de su lista.

## Hallazgos por prioridad

### 1. Crítico — Aislamiento entre empresas incompleto

**Evidencia:** `business-management-api/app/Models/Product.php:11`, `app/Models/Sale.php:10`, `app/Http/Controllers/Api/ProductController.php:26`, `app/Http/Controllers/Api/SaleController.php:31` y `routes/api.php:68`.

Product y Sale no usan el trait BelongsToCompany. Sus listados consultan los registros sin filtro company_id; las rutas comerciales están fuera del grupo company. Los métodos de consulta y cancelación de ventas buscan por identificador sin verificar propiedad de la empresa. Tener una columna company_id o enviar X-Company-Id desde el navegador no resuelve esto.

**Impacto inferido del código:** una cuenta autenticada puede consultar ventas de otros negocios y alcanzar operaciones sobre registros ajenos. El acceso anónimo sigue protegido por Sanctum.

**Corrección:** aplicar aislamiento coherente a modelos, lecturas, escrituras, exportaciones, relaciones y validaciones. Validar pertenencia de cada ID. Probar con dos empresas que cada operación cruzada devuelve 403/404 y no modifica nada.

### 2. Crítico — Un administrador puede conceder el rol super_admin

**Evidencia:** `app/Http/Requests/StoreUserRequest.php:27`, `app/Http/Requests/UpdateUserRequest.php:29` y `app/Http/Controllers/Api/UserController.php:70,120`.

La validación admite cualquier role_id existente y el controlador asigna ese rol de Spatie. También consume el campo role directamente del request sin una lista de roles permitidos. Un administrador de empresa puede crear o actualizar un usuario de su empresa con un rol de alcance global. findUser limita empresa, pero no impide esta elevación.

**Corrección:** separar los roles administrables por empresa de los roles de plataforma; reservar super_admin a una operación exclusiva de plataforma y usar únicamente datos validados. Añadir pruebas de escalamiento por ambos campos, role y role_id.

### 3. Alto — Permisos granulares definidos, pero sin exigirse en operaciones ERP revisadas

**Evidencia:** `routes/api.php:120` y `app/Http/Controllers/Api/Accounting/VoucherController.php:105`.

El grupo ERP exige autenticación y empresa, pero las operaciones de crear, contabilizar o reversar comprobantes revisadas no comprueban un permiso específico. El catálogo de permisos de Spatie y las restricciones de la interfaz no sustituyen la autorización en backend.

**Corrección:** definir una matriz por acción y aplicar Policies, Gates o middleware de permisos. Un usuario de consulta no debe poder contabilizar, modificar nómina ni ajustar inventario mediante llamadas directas.

### 4. Alto — Login ligado a localhost

**Evidencia:** `business-management-frontend/src/store/authStore.js:6` frente a `src/api/axios.js:4`.

El store crea un cliente Axios con `http://127.0.0.1:8000/api`, mientras el cliente general usa VITE_API_URL. Configurar la URL del despliegue no cambia el destino del login: el navegador del cliente intentaría conectarse a su propia máquina.

**Corrección:** usar un único cliente API y una configuración de entorno consistente. Validar inicio de sesión, recarga y cierre desde un equipo distinto del servidor.

### 5. Alto — El servidor confía en los totales de la venta

**Evidencia:** `app/Http/Requests/StoreSaleRequest.php` y `app/Http/Controllers/Api/SaleController.php:84`.

Se aceptan subtotal, tax, discount y total suministrados por el navegador. Los subtotales de las líneas sí se calculan, pero no se reconcilian con la cabecera. Una venta puede guardar líneas por 100.000 y un total de 1 porque ambas cantidades cumplen la validación numérica.

**Corrección:** calcular cabecera e impuestos en servidor con reglas de redondeo definidas; autorizar explícitamente precios manuales y descuentos. Persistir una única representación coherente de los importes.

### 6. Alto — Stock insuficiente por concurrencia o líneas duplicadas

**Evidencia:** `app/Http/Controllers/Api/SaleController.php:58,242`.

La verificación de stock no bloquea productos. Dos ventas pueden leer la misma disponibilidad antes de descontarla. Además, cada línea se valida por separado: un producto con stock 5 y dos líneas de cantidad 4 supera ambas verificaciones antes de descontar 8. La cancelación tampoco bloquea la venta antes de comprobar su estado, con riesgo de reponer dos veces por solicitudes concurrentes.

**Corrección:** agrupar cantidades por producto, bloquear filas dentro de la transacción en orden estable y hacer idempotentes venta y cancelación. Probar competencia real con el motor SQL elegido para producción.

### 7. Alto — POS y Kardex mantienen historiales diferentes

**Evidencia:** `app/Services/StockService.php:16`, `app/Services/Inventory/KardexService.php` y las llamadas del SaleController.

El POS descuenta stock y llama a StockService, que registra previous_stock/new_stock sin los valores de costeo y saldo que usa KardexService. Este último sí calcula costos, balance_qty y balance_value y bloquea el producto. Por tanto, una venta puede cambiar existencias sin que el Kardex conserve los saldos valorizados correspondientes.

**Corrección:** unificar ventas, compras, devoluciones y ajustes en un servicio de inventario transaccional con cantidades, costos y referencias consistentes.

### 8. Alto — Reversión contable incompatible con el balance de prueba

**Evidencia:** `app/Services/Accounting/JournalEntryService.php:142,175` y `app/Services/Reports/TrialBalanceService.php:25`.

La reversión publica el comprobante inverso y cambia el original de posted a reversed. El balance de prueba solo suma posted. Ejemplo: un original de débito a caja/crédito a ingresos por 100 se reversa; para un rango que incluye ambos, el reporte excluye el original e incluye únicamente el inverso. Debería mostrar un efecto neto cero. Los saldos acumulados, que recibieron ambos movimientos, pueden discrepar del reporte.

Además, post rechaza posted, pero no exige exclusivamente draft: un comprobante reversed puede alcanzar otra publicación. Las validaciones de estado se hacen sin un bloqueo transaccional del comprobante, con riesgo adicional de doble contabilización.

**Corrección:** definir estados e inclusión histórica de originales y reversas de forma uniforme; permitir publicar solo borradores, bloquear el comprobante y hacer la transición idempotente. Agrupar toda la reversión en una transacción. Comprobar que auxiliares, saldos y reportes coinciden.

### 9. Alto — Generación contable de tesorería usa campos incompatibles

**Evidencia:** `app/Services/Treasury/TreasuryService.php`, método generateVoucher; modelos Voucher y VoucherLine.

El servicio crea un Voucher con type, pero el modelo usa voucher_type y requiere datos como period_id. Inserta líneas con puc_account_id, mientras el motor contable usa account_id. La creación del comprobante está dentro de un try/catch que registra la excepción y deja continuar el movimiento de tesorería.

**Impacto esperado:** según las restricciones del motor SQL, la generación falla o queda incompleta, mientras el movimiento bancario puede confirmarse. No se demostró el error en ejecución.

**Corrección:** generar mediante JournalEntryService con el esquema real, definir las contrapartidas y evitar confirmar una operación sin la integración contable exigida, o dejarla explícitamente pendiente y recuperable.

### 10. Alto — Facturación electrónica incompleta y estado signed engañoso

**Evidencia:** `app/Services/Dian/DianTransmissionService.php:20` y `app/Http/Controllers/Api/ElectronicInvoice/ElectronicInvoiceController.php`, método generateXml.

El propio servicio indica que XmlSignerService no está implementado. El controlador marca signed después de generar el XML, sin un paso de firma. Existen llamadas SOAP, pero no se verificó aceptación externa ni habilitación. El estado de la interfaz no demuestra que el documento esté firmado o validado.

**Corrección:** separar generated, signed, sent, accepted y rejected; completar la firma y el flujo de integración elegido, probar en el entorno correspondiente y conservar evidencia de las respuestas. No ofrecer la integración como terminada basándose en las pantallas actuales.

### 11. Alto — Relaciones contables aceptadas sin validar empresa

**Evidencia:** `app/Http/Controllers/Api/Accounting/VoucherController.php`, método store.

Las reglas exists para cuentas PUC, terceros y centros de costo no incluyen company_id. El scope del modelo Voucher limita su cabecera, pero la validación de existencia no prueba que los IDs relacionados pertenezcan a esa empresa. Esto puede vincular documentos propios a registros ajenos y producir inconsistencias en consultas y reportes.

**Corrección:** validar por empresa todas las referencias y reforzar las invariantes del esquema donde sea posible. Probar cada referencia cruzada, además del acceso directo al documento.

### 12. Medio — Desactivación sin bloqueo efectivo de sesiones existentes

**Evidencia:** AuthController comprueba is_active al iniciar sesión; EnsureCompanyContext comprueba asignación de empresa y cabecera; CompanyController::toggleActive cambia el estado de la empresa.

En los controles revisados, las peticiones autenticadas no comprueban si la empresa o el usuario siguen activos, ni revocan tokens al desactivarlos. Cambiar el estado puede no bloquear una sesión ya emitida.

**Corrección:** definir la política de suspensión, comprobarla en peticiones protegidas y revocar tokens cuando corresponda. Los tokens tienen expiración configurada; eso no equivale a suspensión inmediata.

### 13. Medio — Funciones visibles todavía de demostración

**Evidencia:** `business-management-frontend/src/pages/accounting/AccountingPeriods.jsx` y `CostCenters.jsx`.

Ambas pantallas usan mockPeriods/mockCenters y anuncian que están en desarrollo. El cliente accounting.js declara endpoints de periodos y centros de costo que no aparecen en las rutas API revisadas.

**Corrección:** completar los flujos elegidos para el MVP y marcar claramente el resto. Verificar las operaciones de apertura/cierre con casos reales preparados por la contadora.

### 14. Alto para lanzamiento — Sin pruebas de negocio incluidas

**Evidencia:** tests/Feature/ExampleTest.php y tests/Unit/ExampleTest.php son los dos tests encontrados: respuesta 200 de la raíz y assertTrue(true). El package.json del frontend no declara un script de pruebas.

No hay cobertura incluida que demuestre aislamiento, permisos, ventas, concurrencia, reversión o cálculos de nómina. Pasar pruebas de ejemplo no demuestra preparación comercial.

**Corrección:** cubrir primero los riesgos anteriores con pruebas de integración y transacciones; luego los flujos críticos de interfaz y la validación funcional con la contadora.

## Aspectos que conservaría

- Separación de API y frontend, servicios de dominio, validaciones y recursos de respuesta.
- Uso de transacciones en varias operaciones.
- Bloqueo de productos dentro de KardexService y de cuentas bancarias en partes de TreasuryService: existe una base para extender el control de concurrencia.
- Motor de comprobantes con borrador, publicación y reversión, y servicios separados para reportes.
- Scoping por empresa ya diseñado para varios modelos ERP; debe completarse y hacerse consistente.
- Límites de solicitudes, control de intentos de login, auditoría y carga diferida de pantallas del frontend.

Son buenas decisiones de estructura. No compensan por sí mismas los defectos de autorización e integridad.

## Orden recomendado de trabajo

| Fase | Trabajo | Criterio para avanzar |
| --- | --- | --- |
| 1. Seguridad de empresas | Aislamiento, referencias, permisos, roles y sesiones suspendidas | Dos empresas y varios roles no pueden leer ni alterar recursos fuera de sus permisos |
| 2. Operación comercial | API de login, totales, stock, cancelaciones y Kardex unificado | Venta, compra y devolución coherentes incluso con reintentos y concurrencia |
| 3. Integridad contable | Publicación, reversión, saldos y tesorería | Balance y auxiliares reconciliados con movimientos de prueba validados por tu hermana |
| 4. Alcance de beta | Completar solo pantallas necesarias; ocultar o identificar módulos en desarrollo | Recorrido completo de un negocio con datos ficticios, sin pasos manuales ocultos |
| 5. Operación SaaS | Despliegue reproducible, backups restaurados, monitoreo, alta de clientes y proceso de cobro | Recuperación probada y primer cliente piloto con alcance y soporte definidos |
| 6. Expansión | Integración electrónica, nómina e impuestos según necesidad validada | Cada módulo demuestra exactitud e integración antes de ofrecerlo comercialmente |

## Mi recomendación comercial

Mantendría una primera oferta acotada de gestión comercial e inventario para un tipo de negocio que puedas entrevistar y atender. Usaría a tu hermana para validar necesidades y reconciliar casos contables, y buscaría después otros tres a cinco usuarios piloto para comprobar que el problema se repite.

Antes de fijar precio o fecha de salida, completaría las primeras tres fases y mediría el coste de atender a un negocio. La cantidad de módulos no es aún una ventaja demostrada frente a otros proveedores; la confiabilidad del flujo elegido y el tiempo que ahorra al usuario sí pueden convertirse en una propuesta de valor.

## Verificación realizada y límites

| Comprobación | Resultado |
| --- | --- |
| Sintaxis PHP de app, bootstrap, config, database, routes y tests | 193 archivos comprobados, cero errores de sintaxis, con PHP 8.2.12 |
| composer validate --no-check-publish --no-interaction | composer.json válido |
| Dependencias de frontend desde caché local | npm ci --offline --ignore-scripts no completó: faltaba zustand en caché |
| Compilación y lint del frontend | No ejecutados por dependencias incompletas |
| Suite Laravel y migraciones | No ejecutadas: la copia descargada no incluye vendor instalado |
| Evaluación visual de la aplicación ejecutada | No realizada; se leyeron componentes y estilos, sin afirmar validación de diseño |
| Integración DIAN, nómina normativa, carga, backups y producción | No probados |

Los problemas descritos son hallazgos concretos del código revisado; su corrección debe verificarse en ejecución. No hay evidencia en esta sesión para afirmar que estos defectos hayan sido explotados ni que exista un despliegue productivo con esta misma versión.

# Business-Management frente a siete proveedores de Colombia

Consulta: 27 de noviembre de 2026. Importes en COP.

## Decisión recomendada

Business-Management tiene una base aprovechable, pero todavía no una ventaja comercial demostrada. Recomiendo concentrar la beta en compras, inventario y ventas de un tipo de comercio al que Francisco pueda acceder, con su hermana contadora como validadora. Antes de añadir módulos, deben corregirse los bloqueos de seguridad e integridad del informe técnico.

La comparación muestra dos mercados distintos: las licencias de trabajo para contadores y los sistemas operativos de empresas. Comparar el precio de uno con el otro sin revisar qué permite cada licencia conduce a una decisión equivocada.

Esto es una comparación documental de los siete proveedores acordados, no un censo completo del mercado colombiano. Las funciones de terceros son ofertas publicadas por los proveedores; no se auditaron sus sistemas ni se probaron sus demos. El estado del proyecto propio procede de la revisión estática del commit mostrado `8924babb35b68740caa4b643f7cd14eea042ffab`, documentada en Revision_Business_Management.md. No se confirmó una versión posterior del repositorio para este informe.

## Precios para empresas y límites relevantes

Las mensualidades equivalentes que exigen pago anual no son cuotas mensuales. Las promociones son una fotografía de la fecha de consulta y no permiten predecir renovaciones. Los precios se presentan como aparecen publicados, sin aplicar un tratamiento tributario propio; donde la ficha no lo aclara, deben confirmarse impuestos, activación y complementos en la oferta final.

| Proveedor y producto | Precio publicado | Condiciones y alcance útil para comparar | Fuente |
| --- | --- | --- | --- |
| Siigo, Administrativo Profesional independiente | $1.642.425/año en promoción; lista $2.189.900/año | Pago anual, descuento para nuevos clientes, 1 usuario, contabilidad y documentos electrónicos ilimitados. No confundir con la licencia para contadores ni asumir que incluye toda la operación de planes superiores. | [S1] |
| Alegra Contabilidad, Emprendedor | $74.900/mes; $674.100/año con descuento, equivalente a $56.175/mes | Ingresos hasta $10 millones/mes, 1 usuario, acceso adicional para contador y 1 bodega. Facturas de venta ilimitadas. | [S2] |
| Loggro Pyme, Básico | $108.990/mes + contabilidad $49.990/mes = $158.980/mes | 30 documentos electrónicos/mes, 1 usuario y 1 establecimiento. El precio base no incluye el complemento contable. El alcance del inventario debe elegirse según plan. | [S3] |
| World Office Cloud, Pyme Plus | Promoción $2.040.000/año, equivalente a $170.000/mes; lista $3.000.000/año | 5 usuarios, 3 sucursales, 3 GB; contabilidad, inventario, cartera y conciliación manual. Pago anual. | [S4] |
| Helisa Cloud Básico | $192.780/mes | 2 usuarios, 1 empresa y hasta 1.200 validaciones electrónicas/año. Usuario adicional $55.000. Parametrización aparte; soporte virtual limitado a 120 minutos/año según ficha. | [S5] |
| Aliaddo, software contable para empresas | Importe empresarial no verificable en el texto público consultado | La página anuncia documentos electrónicos, complementos e integraciones, pero no permitió confirmar una tarifa numérica empresarial. Requiere confirmar el plan concreto; no se usa un precio de terceros. | [S6] |
| Dataico, Emprendedor | $36.000/mes; Empresarial $72.000/mes | Publicita contabilidad, inventario, compras, POS y nómina, con usuarios ilimitados. El volumen de documentos es una condición clave. Las tarifas de la aplicación no son las de su API. | [S7] |

La landing oficial de Dataico muestra 100 documentos/mes en Emprendedor y 4.000 en Empresarial [S8]. Esos cupos no quedaron legibles en la página principal de precios, por lo que conviene corroborarlos antes de contratar. No interpreto el plan gratuito como ilimitado.

### Ejemplo de costo comparable

En Loggro, Estándar cuesta $133.990/mes; sumando contabilidad ($68.990) y una caja POS ($60.990), el subtotal calculado es **$263.970/mes**, o **$3.167.640 por doce meses**, antes de certificados y demás adicionales. La página también lista certificado de Loggro a $120.990/año. Es una suma orientativa de componentes publicados, no una cotización ni una afirmación de que todos sean obligatorios en cada contratación. [S3]

World Office distingue Cloud POS ($680.000/año promocional) de Pyme Plus. Enterprise publica $2.193.000/año promocional y agrega nómina, automatizaciones e IA; anuncia 14 meses por 12 para nuevos clientes hasta el 27 de noviembre de 2026. Esa campaña no debe usarse como tarifa permanente. [S4]

## El mercado específico de contadores

| Proveedor | Oferta publicada | Lo que significa para nuestro producto | Fuente |
| --- | --- | --- | --- |
| Siigo Contador | Gratis para una empresa; Contador ilimitado a $535.900/año, aproximadamente $44.658/mes equivalente | La administración de varias contabilidades tiene competencia de bajo costo; revisar alcance antes de equipararla al sistema operativo de cada negocio. | [S1] |
| Aliaddo Contador | $480.000/año en la ficha consultada: equivalente a $40.000/mes; 2 usuarios y 99 empresas | Incluye contabilidad, cartera, conciliación, libros, periodos, activos fijos y exógena. Multiempresa por sí sola no basta como propuesta comercial. | [S9] |
| Helisa Cloud Contador | Primer año sin costo para un usuario; desde el segundo, $45.000/mes por usuario; hasta 100 empresas | Oferta condicionada a sus términos; la disponibilidad de una licencia económica reduce el atractivo de vender únicamente registros contables genéricos. | [S10] |
| Alegra Espacio Contador | Panel gratuito; las empresas pagan sus respectivos planes | Centraliza clientes y colaboración. Panel gratuito no significa que todas las empresas tengan contabilidad operativa sin costo. | [S11] |

En resultados indexados aparecían otros valores de Aliaddo y Alegra. Para las cifras de las tablas se priorizó el contenido actual abierto en las páginas oficiales, en lugar de reutilizar esos extractos.

## Qué capacidades ya están en la oferta del mercado

- **Contabilidad, inventarios, cartera y reportes:** figuran en las ofertas revisadas, aunque con alcances y condiciones diferentes. Su sola presencia no acredita superioridad de un nuevo producto. [S1–S7]
- **Automatización de documentos:** Siigo anuncia causación DIAN; Aliaddo publica detección de diferencias e importación de documentos; Alegra ofrece registro automatizado y conciliación; World Office reserva automatizaciones avanzadas a Enterprise. No se probó su exactitud en ejecución. [S1, S4, S11, S12]
- **Multiempresa y colaboración:** las ofertas para contadores ya atienden este caso. La solución propia necesita un aislamiento correcto y un flujo de trabajo competitivo, además de un selector de empresas. [S9–S11]

No hay evidencia en esta investigación para afirmar que alguno sea lento, inseguro, difícil de usar o tenga mal soporte. Los límites de documentos, usuarios o modalidad de cobro son condiciones comerciales observables, no defectos técnicos.

## Comparación con Business-Management

| Capacidad | Evidencia en el mercado | Estado acreditado de nuestro proyecto | Acción |
| --- | --- | --- | --- |
| Gestión comercial y POS | Oferta competida con distintos paquetes | Hay módulos de compras, ventas y POS; totales aceptados del navegador y cancelaciones necesitan corrección | Recalcular importes y asegurar transacciones e idempotencia |
| Inventario y costeo | Forma parte de varias soluciones | Hay Kardex, pero el POS registra movimientos por otro servicio | Unificar cantidades, costos y saldos |
| Empresas y usuarios | Existen licencias multiempresa y acceso para contadores | Aislamiento incompleto; posible elevación de rol | Bloqueo previo a cualquier piloto compartido |
| Comprobantes y estados financieros | Parte central de las ofertas contables | Motor presente; reversión incompatible con balance de prueba | Reconciliar libros, saldos y estados con casos contables |
| Bancos y cartera | Las ofertas revisadas cubren estos procesos según plan | Hay tesorería; generación de comprobantes con campos incompatibles | Corregir integración y estados de error |
| Facturación electrónica | Hay ofertas publicadas, sujetas a cupos y planes | Firma XML pendiente; el estado signed no demuestra firma real | Completar integración y verificar aceptación externa |
| Cierre de periodos y centros de costo | Capacidades publicadas en ofertas contables | Pantallas con datos de ejemplo; flujo completo no acreditado | Completar únicamente lo necesario para la beta |
| Nómina e impuestos | Hay productos específicos o módulos por plan | Código presente; exactitud e integración no validadas | Excluir de promesas comerciales hasta validar |
| Importación masiva de compras | Ya hay automatizaciones de documentos en el mercado | No quedó acreditado un flujo equivalente completo en la revisión previa | Validar necesidad y revisar implementación antes de estimar desarrollo |
| Operación como SaaS | El precio depende también de servicio y operación | Login local fijo; pruebas de negocio ausentes en el repo revisado; recuperación no probada | Despliegue reproducible, pruebas críticas y restauración de backup |

Esta tabla no compara la seguridad interna de terceros con nuestro código: se dispone de niveles de evidencia diferentes. La revisión estática propia sí permite identificar bloqueos concretos que deben corregirse.

## Dónde buscar una oportunidad

Mi hipótesis inicial es un producto para **un tipo de comercio pequeño que hoy gestione compras e inventario con trabajo manual**, con acompañamiento cercano al empezar. Se debe escoger el sector después de las entrevistas; no hay evidencia todavía para afirmar que ferreterías, papelerías o distribuidores tengan mayor disposición a pagar.

El problema que Francisco tuvo con la carga de facturas en Kubapp es una buena fuente de casos de prueba: productos inexistentes, nombres diferentes y archivos que requieren correcciones. Esa experiencia personal no prueba demanda de mercado, pero permite construir una demostración concreta.

### Flujo candidato para validar

1. Recibir un lote de archivos de compra con datos de prueba o autorizados.
2. Mostrar qué documentos están completos, duplicados o requieren revisión.
3. Relacionar los productos del proveedor con el catálogo propio; sugerir coincidencias y permitir confirmarlas.
4. Preparar altas de productos faltantes, sin crearlos silenciosamente.
5. Reconciliar cantidades, bases, descuentos e impuestos antes de registrar.
6. Confirmar el lote con trazabilidad y protección ante reintentos, sin repetir facturas ni movimientos.
7. Mostrar al dueño existencias, compras pendientes y resultados; entregar al contador información revisable.

Esto no se presenta como una función exclusiva: otros proveedores ya automatizan compras y documentos. La ventaja solo existiría si el flujo elegido resulta más útil para un grupo concreto y se demuestra con tiempo, errores y uso real.

### Validación con tu hermana y posibles clientes

Prepararía un lote de 20 a 80 compras con variaciones conocidas. Tu hermana definiría el resultado contable esperado. Después compararíamos el flujo actual, un proveedor que ella ya utilice y nuestro prototipo, sin contratar plataformas ni crear cuentas pagas automáticamente.

| Métrica | Qué medir | Criterio propuesto, aún sin validar |
| --- | --- | --- |
| Tiempo total | Desde el archivo hasta el registro revisado | Ahorrar al menos 30% frente al proceso habitual |
| Exactitud | Totales, inventario y asientos contra resultado esperado | Ninguna diferencia sin explicación ni aprobación |
| Reintentos | Cargar dos veces el mismo lote | Cero registros o movimientos duplicados |
| Correcciones | Filas que requieren intervención y pasos para resolverlas | Reducir pasos respecto del proceso actual |
| Uso | Frecuencia con que el negocio repite la tarea | Confirmar necesidad recurrente |
| Pago | Compromiso de piloto pago después de demostrar el resultado | Al menos tres pilotos; no basta una opinión favorable |

## Priorización para las siguientes etapas

| Orden | Trabajo | Condición de salida |
| --- | --- | --- |
| 1 | Corregir aislamiento, roles y permisos del backend | Pruebas con dos empresas y cuentas de distintos permisos |
| 2 | Unificar venta, devolución, inventario y Kardex | Stock y costos coherentes con concurrencia y reintentos |
| 3 | Corregir comprobantes, reversión y tesorería | Libros y reportes reconciliados con tu hermana |
| 4 | Entrevistar a cinco negocios y probar el flujo de compras elegido | Problema recurrente, comparación medible y voluntad de pagar |
| 5 | Preparar beta, recuperación de respaldo, monitoreo y soporte | Operación reproducible y alcance comercial definido |
| 6 | Integración electrónica y expansión según demanda | Flujo externo validado antes de ofrecerlo como terminado |

Se mantendrían Laravel y React. No hay un motivo acreditado en esta investigación para reescribir el proyecto ni para ampliar simultáneamente nómina, impuestos, POS offline, IA y múltiples sectores.

## Precio propio: decisión todavía abierta

Los $49.900–$99.900 mensuales de la conversación inicial siguen siendo **precios para experimentar**, no tarifas validadas. El precio final debe cubrir alojamiento, respaldos, soporte, incorporación de clientes y, si corresponde, documentos electrónicos y APIs.

No definiría un plan ilimitado antes de medir esos costos. Tampoco prometería contabilidad, nómina y DIAN completas al precio de una beta. Una oferta revisable podría cobrar una suscripción por empresa y un servicio acotado de incorporación, siempre que los pilotos demuestren valor y acepten esa estructura.

Dataico publica una opción API con contacto comercial [S7]. Como decisión técnica a evaluar, integrar un proveedor puede reducir el trabajo inicial frente a desarrollar toda la transmisión propia. Antes de elegirlo hay que comprobar cobertura de documentos, costos por volumen, manejo de certificados, reintentos, soporte, exportación y salida del proveedor. Los precios de su aplicación no deben usarse como presupuesto de integración.

## Fuentes oficiales

Consultadas el 27 de noviembre de 2026. Las páginas pueden cambiar después de esa fecha.

[S1]: https://www.siigo.com/precios-siigo/
[S2]: https://www.alegra.com/colombia/contabilidad/precios/
[S3]: https://loggro.com/pymes/planes/
[S4]: https://www.worldoffice.com.co/planes-cloud.html
[S5]: https://helisa.com/producto/cloud-basico/
[S6]: https://aliaddo.com/precios/software-contable/
[S7]: https://www.dataico.com/planes-y-precios
[S8]: https://facturaelectronica.dataico.com/contabilidad/1
[S9]: https://aliaddo.com/precios/plan-contador/
[S10]: https://helisa.com/plan-helisa-contador-cloud/
[S11]: https://www.alegra.com/colombia/contadores/
[S12]: https://aliaddo.com/caracteristicas/causacion-automatica/

- [S1]: [Siigo: planes y precios](https://www.siigo.com/precios-siigo/).
- [S2]: [Alegra Contabilidad: precios](https://www.alegra.com/colombia/contabilidad/precios/).
- [S3]: [Loggro Pyme: planes y complementos](https://loggro.com/pymes/planes/).
- [S4]: [World Office Cloud: planes](https://www.worldoffice.com.co/planes-cloud.html).
- [S5]: [Helisa Cloud Básico](https://helisa.com/producto/cloud-basico/).
- [S6]: [Aliaddo: software contable para empresas](https://aliaddo.com/precios/software-contable/).
- [S7]: [Dataico: planes y precios, incluida opción API](https://www.dataico.com/planes-y-precios).
- [S8]: [Dataico: landing de contabilidad y cupos](https://facturaelectronica.dataico.com/contabilidad/1).
- [S9]: [Aliaddo: plan para contadores](https://aliaddo.com/precios/plan-contador/).
- [S10]: [Helisa: plan Contador Cloud](https://helisa.com/plan-helisa-contador-cloud/).
- [S11]: [Alegra: espacio y funciones para contadores](https://www.alegra.com/colombia/contadores/).
- [S12]: [Aliaddo: causación automática](https://aliaddo.com/caracteristicas/causacion-automatica/).

Para el proyecto propio: informe técnico Revision_Business_Management.md y [repositorio revisado](https://github.com/Franciscooxz/Business-Management). No se efectuó una nueva auditoría funcional durante esta comparación.

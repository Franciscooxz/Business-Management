# SICOVIA ERP — cambios de esta entrega

27 de noviembre de 2026. Copia basada en el ZIP de master de Business-Management obtenido durante la revisión anterior; commit mostrado en GitHub: `8924babb35b68740caa4b643f7cd14eea042ffab`. No se afirmó haber sincronizado cambios posteriores.

## Aplicado

### Identidad

- Nombre elegido: SICOVIA ERP.
- Marca visible cambiada en título HTML, login, navegación, panel de administración, reporte PDF y crédito de documentos.
- APP_NAME del ejemplo y nombre del paquete npm/lockfile actualizados.
- Idioma HTML cambiado a español. Favicon de Vite retirado; no se generó logo.
- Corrección acotada: el cliente de login usa VITE_API_URL con el mismo valor de desarrollo por defecto que el cliente general.
- Eliminados del login los mensajes no demostrados de 1.000 productos, 50 usuarios, disponibilidad 24/7 y seguridad del 100%.

### Archivos retirados: doce

La revisión del frontend encontró diez archivos sin camino de importación desde src/main.jsx, incluidas importaciones lazy literales. Se buscaron referencias adicionales y no se encontraron importaciones dinámicas no literales ni import.meta.glob. No es un analizador de todos los usos externos posibles; la app debe compilarse y probarse antes de desplegar.

1. business-management-frontend/src/App.css — estilos de ejemplo de Vite sin importar.
2. business-management-frontend/src/assets/react.svg — asset de ejemplo sin referencias.
3. business-management-frontend/src/components/layout/Layout.jsx — layout anterior sin consumidores.
4. business-management-frontend/src/components/layout/Navbar.jsx — usado solo por el layout anterior.
5. business-management-frontend/src/components/layout/Sidebar.jsx — usado solo por el layout anterior.
6. business-management-frontend/src/components/products/StockHistoryModal.jsx — sin consumidores.
7. business-management-frontend/src/components/sales/SaleDetailModal.jsx — sin consumidores; la app usa ViewSaleModal.
8. business-management-frontend/src/pages/auth/Register.jsx — sin ruta activa; /register redirige a login.
9. business-management-frontend/src/store/companyStore.js — store duplicado sin consumidores; el contexto activo procede de authStore.
10. business-management-frontend/src/utils/cn.js — helper sin consumidores.
11. business-management-frontend/public/vite.svg — favicon de ejemplo, retirado junto a su referencia HTML.
12. business-management-api/app/Http/Requests/RegisterRequest.php — usado solo por el método de registro eliminado, cuya ruta estaba deshabilitada.

### Funciones y referencias retiradas

- Método AuthController::register y sus imports; no había ruta pública activa. Se conservan login, logout, me y la administración de usuarios.
- Acción register del store del frontend.
- Ruta de registro comentada, que no se ejecutaba.
- Import Toaster de App.jsx sin uso; se conserva el Toaster activo en main.jsx.
- previewPDF sin consumidores.
- Catorce wrappers sin uso del módulo accounting.js: deletePucAccount, updateVoucher, deleteVoucher, getPeriods, getPeriod, createPeriod, closePeriod, getCostCenters, createCostCenter, updateCostCenter, deleteCostCenter, getTrialBalance, getBalanceSheet y getIncomeStmt.
- Los reportes activos de reports.js se conservan. Las pantallas pendientes de periodos y centros de costo se conservan identificadas como desarrollo; sus endpoints no se simulan.

### Documentos del cliente

- Eliminada la empresa ficticia fija de pdfGenerator.js, incluidas dirección, teléfono, correo, sitio y NIT inventados.
- Los cuatro consumidores de PDF pasan la empresa de la sesión. El generador usa una función pura para formar la identidad del emisor; sin nombre de empresa falla explícitamente en vez de fabricar datos.
- No se sustituyen los datos tributarios del cliente por la marca SICOVIA. La marca aparece únicamente como crédito de generación.
- Seis pruebas cubren ausencia de empresa, preferencia de razón social, no reutilización de datos de otro emisor, dígito cero, falta de dígito y separación de marca/emisor.
- No se validó el render visual completo de PDF ni la librería PDF en ejecución. La exactitud de totales sigue dependiendo de las correcciones comerciales pendientes.

### Documentación

- README raíz y README de API adaptados al proyecto real y a los límites de esta entrega.
- AGENTS.md: 45 reglas para desarrollo asistido por IA.
- docs/PLAN_MAESTRO.md: 23 pasos de corrección y prioridades de producto.
- Script npm test para las seis pruebas independientes de datos del emisor.

## Qué no se considera resuelto

El aislamiento entre empresas, escalamiento de roles, autorización de acciones, suspensión de tokens, concurrencia, totales del servidor, integración contable, numeración, firma DIAN, periodos operativos, exactitud normativa, backups y despliegue todavía requieren trabajo. No se ofrece una garantía de seguridad absoluta.

Las dependencias no se removieron ni actualizaron sin instalar y validar su grafo. No se borraron migraciones, datos, credenciales de cuentas existentes, tablas, permisos, reportes activos ni módulos contables por estar incompletos. Las credenciales fijas de seeders son un bloqueo prioritario para cualquier despliegue y siguen pendientes.

No se cambió el nombre ni contenido del repositorio remoto. Se conservan nombres de carpetas y claves de persistencia existentes para evitar romper rutas o sesiones. Marca y dominio comerciales están pendientes de verificación.

## Verificación

- Seis pruebas de datos del emisor: aprobadas con node --test.
- Sintaxis de 19 archivos JS fuente: comprobada sin errores. Esto no incluye parseo JSX.
- Grafo local: 90 archivos fuente alcanzables desde main.jsx, sin imports relativos faltantes ni archivos fuente huérfanos según el analizador usado.
- Sintaxis PHP: ver VALIDACION.txt para el resultado final de esta entrega.
- Instalación completa, build, ESLint, migraciones, suite Laravel, navegador, PDF visual e integración DIAN: no ejecutados. La revisión anterior no pudo completar npm ci offline por falta de dependencias y la copia no tiene vendor.

Las verificaciones parciales no demuestran que el ERP funcione en producción. Antes de mezclar esta copia con cambios nuevos del proyecto, revisar diferencias y ejecutar la suite con dependencias instaladas.

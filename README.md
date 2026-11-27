# SICOVIA ERP

**Sistema Integral de Contabilidad, Operaciones, Ventas, Inventario y Administración.**

ERP para empresas colombianas, construido con Laravel 12 y React/Vite. Esta entrega incorpora limpieza inicial y cambio de nombre sobre Business-Management. Tiene bloqueos conocidos pendientes: no es una versión preparada para producción.

## Documentación

- [Plan maestro: correcciones, producto y prioridades](docs/PLAN_MAESTRO.md)
- [Cambios aplicados y validación](docs/CAMBIOS_Y_VALIDACION.md)
- [Reglas para agentes de IA](AGENTS.md)

## Estructura

- `business-management-api`: API Laravel, autenticación Sanctum y permisos Spatie.
- `business-management-frontend`: interfaz React/Vite.

Se conservan las rutas técnicas de carpetas para facilitar la continuidad del proyecto. La marca visible pasa a ser SICOVIA ERP.

## Desarrollo local

Requiere PHP 8.2+, Composer, una base de datos compatible, Node compatible con la versión de Vite y npm. Usar los lockfiles incluidos. Los pasos siguientes están documentados; la instalación completa no pudo ejecutarse en el entorno de esta revisión.

Backend, desde `business-management-api`:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Ajustar la base de datos en `.env` antes de migrar. La autenticación pública por registro está deshabilitada; las cuentas se administran desde el sistema.

**No ejecutar seeders sobre producción:** los seeders existentes contienen credenciales de demostración pendientes de reemplazar por un proceso seguro de alta inicial. Para una base de desarrollo aislada, revisar `DatabaseSeeder.php` antes de ejecutar `php artisan db:seed`. El README anterior estaba desactualizado: `ProductSeeder` ya no se invoca.

Frontend, desde `business-management-frontend`:

```powershell
npm ci
```

Crear `.env` con:

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api
```

Después:

```powershell
npm run dev
```

El login ahora usa `VITE_API_URL`; el origen, HTTPS y CORS se deben configurar según el despliegue real. No subir `.env`, bases de datos, tokens ni certificados.

## Verificación

```powershell
# En business-management-frontend
npm test
npm run lint
npm run build

# En business-management-api
php artisan test
```

`npm test` ejecuta seis casos sobre los datos del emisor de documentos sin dependencias externas. No es una suite completa del ERP. Build, lint, migraciones y suite Laravel siguen pendientes de ejecutarse con sus dependencias y entorno configurados.

## Marca y datos del cliente

SICOVIA ERP es la marca del software. La empresa que aparece como emisora en un PDF es la empresa del usuario, nunca una dirección, NIT o dominio inventado del producto. Verificar marca y dominio antes de lanzamiento comercial.

## Licencia

Se conserva la declaración original del repositorio: Libre uso.

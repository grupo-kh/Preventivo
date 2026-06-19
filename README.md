# Preventivo · Dashboard de Mantenimiento Preventivo

Dashboard web (PHP, solo lectura/gestión) para **mantenimiento preventivo**:
planificación de revisiones, próximas intervenciones, cumplimiento, histórico,
calendario laboral y gestión de operarios.

## 🧱 Stack

- **PHP 8.1** sobre Apache (XAMPP).
- **PostgreSQL** (PDO `pgsql`) — único motor en runtime.
- **Composer**: PhpSpreadsheet (lectura de Excel) y mPDF (exportación PDF).
- Frontend en HTML + JS vanilla.

## 🚀 Puesta en marcha

```bash
# 1. Dependencias PHP
composer install

# 2. Configuración: copia la plantilla y rellena tus valores
cp .env.example .env
#   Edita .env (PostgreSQL, credenciales de login, ruta del Excel de setup).

# 3. Base de datos PostgreSQL
#   Crea la BD y aplica las migraciones de migrations/ en orden (001, 002, …).
```

Sirve el proyecto desde la raíz web de Apache y accede vía navegador.

## ⚙️ Configuración (`.env`)

Toda la configuración sensible (host/BD/usuario/contraseña, rutas) se inyecta
**exclusivamente** por variables de entorno desde `.env` (no versionado).

- `.env` **nunca** se versiona (está en `.gitignore`).
- El repositorio **no contiene** hosts, IPs, rutas de red ni credenciales reales:
  los valores por defecto en código están vacíos. Ver [`.env.example`](.env.example).
- Las contraseñas de login se almacenan como **hash bcrypt** (`MANT_*_PASS_HASH`),
  nunca en texto plano.

## 📂 Estructura

```
preventivo/
├── index.php            Entrada → dashboard de mantenimiento
├── config/database.php  Conexión (valores vía .env)
├── includes/            Cabecera, helpers
├── api/                 Endpoints JSON (mant_*)
├── views/               Vistas (semana, próximas, cumplimiento, histórico, calendario, operarios)
├── lib/                 Lógica (stores de mantenimiento, calendario, auth)
├── migrations/          Esquema PostgreSQL
├── tools/               Setup: importador Excel→PG, planificador
└── vendor/              Dependencias Composer
```

## 🔒 Seguridad

- Secretos y configuración del entorno **solo** en `.env` (no versionado).
- El secreto de firma de tokens QR (`config/qr_secret.dat`) está excluido del repo.
- Dashboard de mantenimiento sobre PostgreSQL.

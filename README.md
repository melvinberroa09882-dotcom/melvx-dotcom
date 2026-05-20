# Dulce Delicias RD — Sistema v3 🍰

## 🚀 Instalación

1. Importar `database.sql` en phpMyAdmin
2. Copiar carpeta en `htdocs/dulce_delicias/`
3. Ajustar credenciales en `config/db.php`
4. Instalar PHPMailer (ver abajo)

## 📧 Configurar PHPMailer para correos reales

### Paso 1 — Descargar PHPMailer
Descarga desde: https://github.com/PHPMailer/PHPMailer/releases
Descomprime y copia la carpeta `src/` dentro de:
```
dulce_delicias/includes/PHPMailer/src/
```
Debe quedar:
```
includes/
  PHPMailer/
    src/
      PHPMailer.php
      SMTP.php
      Exception.php
```

### Paso 2 — Configurar Gmail
Abre `includes/functions.php` y cambia estas líneas:
```php
$smtp_user = 'TU_CORREO@gmail.com';      // Tu Gmail
$smtp_pass = 'XXXX XXXX XXXX XXXX';      // Contraseña de aplicación
```

### Paso 3 — Contraseña de Aplicación Gmail
1. Ve a myaccount.google.com → Seguridad
2. Activa verificación en 2 pasos
3. Busca "Contraseñas de aplicación"
4. Genera una para "Correo / Windows"
5. Copia las 16 letras y pégala en functions.php

## 🔑 Accesos de Prueba

| Portal | URL | Usuario | Clave |
|--------|-----|---------|-------|
| Admin  | login_admin.php | admin | 12345 |
| Cliente | login_cliente.php | maria@ejemplo.com | cliente123 |

## 📁 Estructura
```
index.php           → Redirige según sesión
login_admin.php     → Login administradores
login_cliente.php   → Login clientes
dashboard.php       → Panel admin (CRUD completo)
cliente_home.php    → Portal cliente
registro.php        → Registro de clientes
config/db.php       → Conexión base de datos
includes/
  session.php       → Manejo de sesiones
  functions.php     → Funciones + envío de correo PHPMailer
  PHPMailer/src/    → ← Colocar aquí PHPMailer
```

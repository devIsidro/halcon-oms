# Halcon OMS — Order Management System

Sistema de gestión de órdenes para distribuidora de materiales de construcción. Proyecto académico full-stack desarrollado con **PHP + MySQL** como tecnologías principales.

---

## Características

- **Autenticación con 5 roles**: Admin, Vendedor, Almacén, Repartidor y Cliente
- **CRUD completo de órdenes** con asignación de productos y cálculo de totales
- **Tracking en tiempo real** con historial de estados por orden
- **Dashboard con métricas** diferenciado por rol
- **Portal del cliente** para consultar pedidos, tracking y facturas
- **Módulo de facturas** con cálculo de IVA y estados de pago
- **Subida de evidencias de entrega** (imágenes y PDFs) con drag & drop
- **Gestión de inventario** con alertas de stock bajo
- **Flujo de trabajo completo**: Pendiente → Confirmada → Almacén → En Ruta → Entregada

---

## Stack

| Capa | Tecnología |
|------|------------|
| Backend | PHP 8.x |
| Base de datos | MySQL 8.x / MariaDB |
| Frontend | HTML5, CSS3, JavaScript (vanilla) |
| Servidor | Apache (XAMPP / LAMP) |

---

## Instalación

### Requisitos
- PHP >= 8.0
- MySQL >= 8.0 o MariaDB >= 10.4
- Apache con `mod_rewrite` habilitado
- XAMPP, LAMP o servidor equivalente

### Pasos

**1. Clonar el repositorio**
```bash
git clone https://github.com/tu-usuario/halcon-oms.git
cd halcon-oms
```

**2. Mover a la carpeta del servidor web**
```bash
# XAMPP en Windows
xcopy /E /I . C:\xampp\htdocs\halcon-oms

# XAMPP en Mac/Linux
cp -r . /Applications/XAMPP/htdocs/halcon-oms
# o
cp -r . /var/www/html/halcon-oms
```

**3. Crear la base de datos**

Abre phpMyAdmin o tu cliente MySQL y ejecuta:
```bash
mysql -u root -p < database.sql
```
O desde phpMyAdmin: **Importar** → seleccionar `database.sql`

**4. Configurar la conexión a BD**

Edita `config/db.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // tu usuario MySQL
define('DB_PASS', '');           // tu contraseña MySQL
define('DB_NAME', 'halcon_oms');
```

**5. Permisos de la carpeta de uploads**
```bash
chmod 755 uploads/
chmod 755 uploads/evidencia/
```

**6. Acceder al sistema**

Abre tu navegador en:
```
http://localhost/halcon-oms/
```

---

## Cuentas de demostración

Todas usan la contraseña: **`password`**

| Email | Rol | Acceso |
|-------|-----|--------|
| admin@halcon.com | Administrador | Dashboard completo, usuarios, reportes |
| vendedor@halcon.com | Vendedor | Crear y gestionar órdenes |
| almacen@halcon.com | Almacén | Preparar y despachar pedidos |
| repartidor@halcon.com | Repartidor | Entregas y subida de evidencias |
| cliente@halcon.com | Cliente | Portal: pedidos, tracking, facturas |

---

## Estructura del proyecto

```
halcon-oms/
├── index.php                  # Login
├── dashboard.php              # Redirect por rol
├── database.sql               # Esquema + datos de ejemplo
├── .htaccess                  # Configuración Apache
│
├── config/
│   ├── db.php                 # Conexión PDO a MySQL
│   ├── auth.php               # Sesiones y control de acceso
│   └── layout.php             # Helpers de UI (sidebar, topbar, iconos)
│
├── auth/
│   └── logout.php
│
├── assets/
│   └── css/
│       └── style.css          # Estilos globales (dark theme)
│
├── uploads/
│   └── evidencia/             # Archivos subidos por repartidores
│
└── views/
    ├── admin/
    │   ├── dashboard.php      # Métricas generales
    │   ├── ordenes.php        # Lista con filtros
    │   ├── orden_detalle.php  # Detalle + tracking + cambio de estado
    │   ├── orden_nueva.php    # Crear orden con múltiples productos
    │   ├── productos.php      # CRUD de inventario
    │   ├── usuarios.php       # Gestión de usuarios
    │   └── facturas.php       # Emisión y seguimiento de facturas
    ├── vendedor/
    │   └── dashboard.php
    ├── almacen/
    │   └── dashboard.php      # Cola de preparación y despacho
    ├── repartidor/
    │   ├── dashboard.php      # Órdenes en ruta + confirmar entrega
    │   └── subir_evidencia.php
    └── cliente/
        ├── dashboard.php      # Portal con barra de progreso visual
        ├── orden_detalle.php  # Tracking + evidencias
        └── facturas.php       # Historial de facturas con IVA
```

---

## Flujo de una orden

```
[Vendedor] Crea orden
      ↓ pendiente
[Vendedor] Confirma
      ↓ confirmada
[Almacén] Prepara material
      ↓ en_almacen
[Almacén] Despacha
      ↓ en_ruta
[Repartidor] Sube evidencia + confirma entrega
      ↓ entregada
[Admin/Vendedor] Emite factura
```

---

## Capturas de pantalla

> Agregar capturas después de correr el proyecto localmente.

---

## Autor

**Jorge** — Proyecto académico de Full-Stack Web Development  
Universidad · Villahermosa, Tabasco · 2026

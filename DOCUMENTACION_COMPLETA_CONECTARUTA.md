# Documentacion Completa - ConectaRuta

## Fase 1: Definicion del Problema (detalle)
- **Que problema resuelve el software?**  
  ConectaRuta elimina informalidad y falta de trazabilidad en transporte intermunicipal/urbano, permitiendo a pasajeros encontrar conductores en tiempo real con precios transparentes y seguridad (registro de conductor, ruta y viaje).
- **A quien esta dirigido?**  
  - Pasajeros frecuentes (trabajo/estudio/comercio) que necesitan traslados rapidos y seguros.  
  - Conductores (formales o en transicion) que buscan mas demanda y gestion digital de sus viajes.  
  - Administradores/operacion que requieren visibilidad de flota y metricas.
- **Que necesidades especificas atiende?**  
  - Localizar conductores activos en mapa y reservar al instante.  
  - Tarifas sugeridas y transparentes; registro de origen/destino y datos del conductor.  
  - Trazabilidad y seguridad: viajes registrados, usuarios verificados, calificaciones.  
  - Para conductores: activar disponibilidad, recibir solicitudes y aceptar en su panel; reducir cupos vacios.  
  - Para operacion: datos centralizados en la nube (Cloud SQL) y despliegue reproducible (Docker + Cloud Run).
- **Entregable (29 sep - 3 oct):**  
  Presentacion (PowerPoint) con problema, objetivo general, objetivos especificos y funcionalidades principales (mapa en vivo, solicitudes/aceptacion, autenticacion, conexion Cloud SQL/Cloud Run, calificaciones, metodos de pago).
## Sistema de Gestion de Transporte Intermunicipal

---

## 📋 Tabla de Contenidos

1. [Resumen Ejecutivo](#1-resumen-ejecutivo)
2. [Analisis de la Problematica](#2-analisis-de-la-problematica)
3. [Solucion Propuesta](#3-solucion-propuesta)
4. [Arquitectura del Sistema](#4-arquitectura-del-sistema)
5. [Especificaciones Tecnicas](#5-especificaciones-tecnicas)
6. [Modelo de Base de Datos](#6-modelo-de-base-de-datos)
7. [Documentacion de la API](#7-documentacion-de-la-api)
8. [Guia de Instalacion](#8-guia-de-instalacion)
9. [Manual de Usuario](#9-manual-de-usuario)
10. [Seguridad y Cumplimiento](#10-seguridad-y-cumplimiento)
11. [Monitoreo y Analitica](#11-monitoreo-y-analitica)
12. [Plan de Escalabilidad](#12-plan-de-escalabilidad)

---

## 1. Resumen Ejecutivo

### 1.1 Vision del Proyecto

ConectaRuta es una plataforma digital innovadora que revoluciona el transporte intermunicipal en Colombia, conectando pasajeros con conductores de manera segura, eficiente y transparente.

### 1.2 Objetivos Principales

- **Digitalizar** el transporte informal intermunicipal
- **Garantizar seguridad** mediante verificacion y trazabilidad
- **Optimizar recursos** maximizando ocupacion de vehiculos
- **Formalizar economia** generando oportunidades reguladas
- **Mejorar accesibilidad** al transporte para todos

### 1.3 Propuesta de Valor

#### Para Pasajeros
- ✅ Disponibilidad 24/7 con reservas instantaneas
- ✅ Precios transparentes y competitivos
- ✅ Seguridad garantizada con conductores verificados
- ✅ Multiples opciones de pago
- ✅ Sistema de calificaciones confiable

#### Para Conductores
- ✅ Acceso a base amplia de clientes
- ✅ Optimizacion de ingresos
- ✅ Pagos seguros y automaticos
- ✅ Herramientas de gestion profesional
- ✅ Construccion de reputacion

### 1.4 Indicadores Clave

| Metrica | Objetivo Año 1 | Impacto Esperado |
|---------|----------------|------------------|
| Usuarios Registrados | 10,000+ | Alto |
| Viajes Completados | 50,000+ | Alto |
| Tasa de Satisfaccion | 4.5/5.0 | Critico |
| Cobertura Geografica | 5 Departamentos | Medio |
| Ingresos Mensuales | $50M COP | Alto |

---

## 2. Analisis de la Problematica

### 2.1 Contexto: San Estanislao - Cartagena

#### Situacion Actual del Transporte

**Buses Tradicionales (Linea Arenal)**
- ⏰ Horario limitado: 4:00 AM - 6:00 PM
- 🕐 Frecuencia baja: Cada hora (o mas)
- 💰 Precio fijo: $10,000 COP
- 🚌 Servicio incomodo: Unidades llenas, multiples paradas
- 🚫 Sin flexibilidad: Esperas prolongadas

**Carros Particulares Informales**

Ventajas:
- Mas rapidos y comodos
- Horarios flexibles
- Rutas directas

Problemas:
- No hay forma de encontrarlos facilmente
- Requiere contacto previo del conductor
- Precios variables ($15,000 - $20,000)
- Cero seguridad ni trazabilidad
- Negociacion incomoda

### 2.2 Casos de Uso Reales

#### 📦 Caso 1: Maria, Comerciante de San Estanislao
**Perfil:** Vendedora que viaja diario a Bazurto (Cartagena)
- Sale a las 5:00 AM para vender
- Bus 4:00 AM: Llega 6:30 AM (2.5 horas) - $10,000
- Carro particular: Llamar multiples contactos
- Espera en la calle: Sin garantia de transporte

#### 🎓 Caso 2: Andres, Estudiante Universitario
**Perfil:** Estudia en Universidad de Cartagena
- Clases a las 7:00 AM
- Bus 5:00 AM muy temprano
- Bus 6:00 AM llega justo
- Si pierde el bus, pierde la clase completa

#### 🚗 Caso 3: Pedro, Conductor Informal
**Perfil:** Hace la ruta 2-3 veces al dia
- Pasajeros solo son conocidos
- Viaja con cupos vacios frecuentemente
- Sin forma de anunciar disponibilidad

### 2.3 Impacto Socioeconomico

#### Problemas Identificados
1. **Perdida de oportunidades**: Estudiantes pierden clases, trabajadores empleos
2. **Ineficiencia economica**: Tiempo perdido en esperas
3. **Inseguridad**: Viajes no registrados, sin seguro
4. **Desigualdad**: Sin contactos, sin transporte
5. **Informalidad**: Economia no regulada

#### Datos del Problema
- **Tiempo promedio de espera**: 45-90 minutos
- **Costo oportunidad**: $50,000-100,000 COP por dia perdido
- **Tasa de viajes fallidos**: 30-40%
- **Inseguridad**: 0% de viajes con seguro

---

## 3. Solucion Propuesta

### 3.1 Concepto Innovador

**"El Uber intermunicipal + Sistema de rutas en tiempo real"**

Plataforma digital que combina:
- 🗺️ Mapa en tiempo real de conductores disponibles
- 📍 Geolocalizacion para ver quien esta cerca
- 📱 Reserva instantanea o programada
- 💳 Pagos digitales (Nequi, Daviplata, tarjeta, efectivo)
- ⭐ Sistema de confianza con calificaciones

### 3.2 Caracteristicas Principales

#### Sistema de Busqueda Inteligente
- Filtros avanzados por origen, destino, fecha, precio
- Resultados en tiempo real
- Ordenamiento por relevancia, precio, calificacion
- Sugerencias de rutas alternativas

#### Reservas y Gestion
- Reserva instantanea con confirmacion inmediata
- Programacion de viajes futuros
- Modificacion y cancelacion flexible
- Codigos QR para verificacion

#### Pagos Integrados
- Multiple metodos: Tarjeta, Nequi, Daviplata, Efectivo
- Procesamiento seguro con 3D Secure
- Comisiones transparentes
- Sistema de reembolsos automatico

#### Comunicacion en Tiempo Real
- Chat integrado pasajero-conductor
- Notificaciones push
- Seguimiento GPS del viaje
- Alertas de seguridad

### 3.3 Modelo de Negocio

#### Generacion de Ingresos
1. **Comision por servicio**: 10-15% del valor del viaje
2. **Servicios premium**: Prioridad, garantia de viaje
3. **Publicidad local**: Negocios en rutas
4. **Datos y analiticas**: Informacion de movilidad

#### Segmentos de Mercado
- **Estudiantes**: 40% del mercado
- **Comerciantes/Trabajadores**: 35%
- **Turistas/Visitantes**: 15%
- **Transporte ocasional**: 10%

---

## 4. Arquitectura del Sistema

### 4.1 Diagrama de Arquitectura

```
┌─────────────────────────────────────────────────────┐
│              CONECTARUTA - ARQUITECTURA             │
├─────────────────────────────────────────────────────┤
│  CAPA DE PRESENTACION                               │
│  ├─ Frontend Web Responsive (Bootstrap 5.3+)        │
│  ├─ JavaScript ES6+ / Vanilla JS                    │
│  ├─ Google Maps JS API + Places                    │
│  └─ PWA (Progressive Web App)                       │
├─────────────────────────────────────────────────────┤
│  CAPA DE APLICACION                                 │
│  ├─ PHP 8.1+ (Backend)                              │
│  ├─ Arquitectura MVC                                │
│  ├─ API REST (JSON)                                 │
│  ├─ WebSocket Server (Tiempo Real)                  │
│  └─ Sistema de Colas (Jobs)                         │
├─────────────────────────────────────────────────────┤
│  CAPA DE NEGOCIO                                    │
│  ├─ Gestion de Usuarios                             │
│  ├─ Motor de Reservas                               │
│  ├─ Sistema de Pagos                                │
│  ├─ Motor de Calificaciones                         │
│  └─ Sistema de Notificaciones                       │
├─────────────────────────────────────────────────────┤
│  CAPA DE DATOS                                      │
│  ├─ MySQL 8.0+ (Base de Datos Principal)            │
│  ├─ Redis (Cache y Sesiones)                        │
│  ├─ Sistema de Archivos (Uploads)                   │
│  └─ Logs y Auditoria                                │
├─────────────────────────────────────────────────────┤
│  SERVICIOS EXTERNOS                                 │
│  ├─ Pasarelas de Pago (Wompi, ePayco, PlaceToPay)  │
│  ├─ OpenStreetMap / Google Maps JS API                         │
│  ├─ Email (SMTP / SendGrid)                         │
│  ├─ SMS (Twilio)                                    │
│  └─ Cloud Storage (Opcional)                        │
└─────────────────────────────────────────────────────┘
```

### 4.2 Tecnologias Implementadas

#### Backend Stack
- **PHP 8.1+**: Lenguaje principal del servidor
- **MySQL 8.0+**: Base de datos relacional
- **Apache/Nginx**: Servidor web
- **Composer**: Gestion de dependencias
- **PDO**: Conexion segura a base de datos

#### Frontend Stack
- **HTML5/CSS3**: Estructura y estilos
- **Bootstrap 5.3+**: Framework CSS responsivo
- **JavaScript ES6+**: Logica del cliente
- **Font Awesome 6.4+**: Iconos
- **Chart.js**: Graficos y estadisticas
- **Google Maps JS API**: Mapas interactivos

#### Seguridad
- **Encriptacion AES-256-GCM**: Datos sensibles
- **Tokens JWT**: Autenticacion API
- **CSRF Protection**: Formularios seguros
- **Validacion de entrada**: Prevencion de ataques
- **3D Secure**: Pagos con tarjeta
- **Rate Limiting**: Proteccion contra abusos

#### Comunicacion
- **WebSocket**: Actualizaciones en tiempo real
- **API REST**: Servicios web
- **JSON**: Formato de datos
- **SMTP**: Notificaciones email
- **HTTPS**: Conexion segura

---

## 5. Especificaciones Tecnicas

### 5.1 Estructura del Proyecto

```
conectaruta/
├── 01_configuracion/          # Configuracion global
│   ├── config.php             # Configuracion principal
│   ├── Seguridad.php          # Sistema de seguridad
│   ├── Middleware.php         # Middleware de autenticacion
│   ├── Validador.php          # Sistema de validacion
│   ├── ProcesadorPagos.php    # Procesamiento de pagos
│   ├── Monitoreo.php          # Sistema de monitoreo
│   ├── WebSocketServer.php    # Servidor WebSocket
│   └── env.php                # Variables de entorno
│
├── 02_basedatos/              # Base de datos
│   ├── estructura.sql         # Estructura completa
│   ├── consultas.sql          # Consultas predefinidas
│   └── indices_optimizacion.sql # Indices de rendimiento
│
├── 03_vistas/                 # Interfaz de usuario
│   ├── pasajero/              # Vistas de pasajeros (8 archivos)
│   ├── conductor/             # Vistas de conductores (9 archivos)
│   ├── administrador/         # Vistas de admin (15 archivos)
│   ├── autenticacion/         # Login, registro (5 archivos)
│   └── includes/              # Componentes reutilizables (4)
│
├── 04_api/                    # API REST
│   ├── autenticacion/         # API de auth (9 archivos)
│   ├── pagos/                 # API de pagos (11 archivos)
│   ├── viajes/                # API de viajes (7 archivos)
│   ├── reservas/              # API de reservas (4 archivos)
│   └── admin/                 # API de admin (9 archivos)
│
├── 05_controladores/          # Controladores MVC
│   ├── ControladorUsuario.php # Gestion de usuarios
│   ├── ControladorReserva.php # Gestion de reservas
│   └── ControladorComision.php# Gestion de comisiones
│
├── 06_modelos/                # Modelos MVC
│   ├── Usuario.php            # Modelo usuarios
│   ├── Viaje.php              # Modelo viajes
│   ├── Reserva.php            # Modelo reservas
│   ├── Pago.php               # Modelo pagos
│   └── Comision.php           # Modelo comisiones
│
├── 07_ayudantes/              # Clases auxiliares
│   └── GeneradorRecibosPDF.php# Generacion PDF
│
├── 08_publico/                # Archivos publicos
│   ├── css/                   # Estilos (7 archivos)
│   ├── js/                    # JavaScript (3 archivos)
│   ├── img/                   # Imagenes
│   └── subidas/               # Archivos subidos
│
├── 09_registros/              # Logs del sistema
│
├── index.php                  # Punto de entrada principal
├── Dockerfile                 # Configuracion Docker
├── .env.example               # Variables de entorno
└── composer.json              # Dependencias PHP
```

### 5.2 Componentes Principales

#### Sistema de Autenticacion
- Registro de usuarios con validacion completa
- Login seguro con proteccion contra ataques
- Recuperacion de contraseña por email
- Tokens de sesion con seguridad avanzada
- Control de acceso basado en roles

#### Gestion de Viajes
- Creacion de viajes por conductores
- Busqueda con filtros avanzados
- Reserva de cupos en tiempo real
- Seguimiento GPS con mapas interactivos
- Sistema de calificaciones y reputacion

#### Sistema de Pagos
- Multiples metodos: Tarjeta, Nequi, Daviplata, Efectivo
- Pasarelas integradas: Wompi, ePayco, PlaceToPay
- Procesamiento seguro con 3D Secure
- Comisiones automaticas y transparentes
- Retiro de ganancias con multiples opciones

#### Monitoreo en Tiempo Real
- Dashboard administrativo con metricas en vivo
- Mapa de viajes activos con GPS
- Notificaciones push instantaneas
- Sistema de alertas automatizado
- Reportes automaticos en PDF

#### Sistema de Seguridad
- Encriptacion AES-256-GCM para datos sensibles
- Tokens JWT para autenticacion API
- CSRF Protection en formularios
- Validacion de entrada con whitelist
- Analisis de riesgo y deteccion de fraude
- Rate limiting para prevenir ataques

---

## 6. Modelo de Base de Datos

### 6.1 Diagrama Entidad-Relacion

```
┌─────────────────┐    ┌─────────────────┐    ┌─────────────────┐
│    USUARIOS     │    │     VIAJES      │    │    RESERVAS     │
├─────────────────┤    ├─────────────────┤    ├─────────────────┤
│ id (PK)         │◄───┤ id (PK)         │◄───┤ id (PK)         │
│ nombre          │    │ conductor_id    │    │ viaje_id        │
│ apellido        │    │ vehiculo_id     │    │ pasajero_id     │
│ email           │    │ origen          │    │ cantidad_asientos│
│ telefono        │    │ destino         │    │ precio_total    │
│ contrasena_hash │    │ fecha_viaje     │    │ codigo_reserva  │
│ tipo_usuario    │    │ hora_salida     │    │ metodo_pago     │
│ foto_perfil     │    │ precio_asiento  │    │ estado          │
│ estado          │    │ asientos_total  │    │ fecha_reserva   │
│ fecha_registro  │    │ asientos_disp   │    └─────────────────┘
└─────────────────┘    │ estado          │
         │             │ fecha_creacion  │
         │             └─────────────────┘
         │                      │
         │                      │
┌─────────────────┐    ┌─────────────────┐
│    VEHICULOS    │    │     PAGOS       │
├─────────────────┤    ├─────────────────┤
│ id (PK)         │◄───┤ id (PK)         │
│ conductor_id    │    │ reserva_id      │
│ placa           │    │ monto           │
│ marca           │    │ metodo_pago     │
│ modelo          │    │ estado          │
│ año             │    │ referencia_tx   │
│ color           │    │ fecha_pago      │
│ asientos_totales│    └─────────────────┘
│ estado          │
│ fecha_registro  │
└─────────────────┘
```

### 6.2 Tablas Principales

#### Tabla: usuarios
Gestion de todos los usuarios del sistema

```sql
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  telefono VARCHAR(15) UNIQUE,
  contrasena_hash VARCHAR(255) NOT NULL,
  tipo_usuario ENUM('pasajero','conductor','admin','administrador') DEFAULT 'pasajero',
  foto_perfil VARCHAR(255),
  fecha_nacimiento DATE,
  verificado BOOLEAN DEFAULT 0,
  estado ENUM('activo','suspendido','inactivo') DEFAULT 'activo',
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ultima_conexion TIMESTAMP NULL,
  INDEX idx_email (email),
  INDEX idx_tipo_usuario (tipo_usuario),
  INDEX idx_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Campos Importantes:**
- `tipo_usuario`: Define el rol y permisos
- `verificado`: Para validacion de identidad
- `estado`: Control de acceso al sistema

#### Tabla: vehiculos
Informacion de vehiculos de conductores

```sql
CREATE TABLE vehiculos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conductor_id INT NOT NULL,
  placa VARCHAR(10) UNIQUE NOT NULL,
  marca VARCHAR(50) NOT NULL,
  modelo VARCHAR(50) NOT NULL,
  año INT NOT NULL,
  color VARCHAR(30) NOT NULL,
  asientos_totales INT DEFAULT 4,
  foto_vehiculo VARCHAR(255),
  soat_vencimiento DATE,
  tecnomecanica_vencimiento DATE,
  estado ENUM('activo','inactivo','mantenimiento') DEFAULT 'activo',
  fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conductor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  INDEX idx_conductor (conductor_id),
  INDEX idx_placa (placa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Caracteristicas:**
- Validacion de documentos (SOAT, tecnomecanica)
- Control de estado del vehiculo
- Relacion uno-a-muchos con conductor

#### Tabla: viajes
Viajes publicados por conductores

```sql
CREATE TABLE viajes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conductor_id INT NOT NULL,
  vehiculo_id INT,
  origen VARCHAR(100) NOT NULL,
  destino VARCHAR(100) NOT NULL,
  fecha_viaje DATE NOT NULL,
  hora_salida TIME NOT NULL,
  precio_por_asiento DECIMAL(10,2) NOT NULL,
  asientos_totales INT DEFAULT 4,
  asientos_disponibles INT DEFAULT 4,
  descripcion TEXT,
  estado ENUM('activo','completado','cancelado','en_curso') DEFAULT 'activo',
  fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conductor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id) ON DELETE SET NULL,
  INDEX idx_conductor_fecha (conductor_id, fecha_viaje),
  INDEX idx_origen_destino (origen, destino),
  INDEX idx_fecha_estado (fecha_viaje, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Funcionalidades:**
- Control de disponibilidad de asientos
- Estados del viaje (activo, en curso, completado)
- Indices optimizados para busqueda

#### Tabla: reservas
Reservas realizadas por pasajeros

```sql
CREATE TABLE reservas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  viaje_id INT NOT NULL,
  pasajero_id INT NOT NULL,
  cantidad_asientos INT DEFAULT 1,
  precio_total DECIMAL(10,2) NOT NULL,
  codigo_reserva VARCHAR(20) UNIQUE NOT NULL,
  metodo_pago ENUM('efectivo','nequi','daviplata','tarjeta') DEFAULT 'efectivo',
  punto_recogida VARCHAR(200),
  notas TEXT,
  estado ENUM('pendiente','confirmada','cancelada','completada') DEFAULT 'confirmada',
  fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  fecha_cancelacion TIMESTAMP NULL,
  FOREIGN KEY (viaje_id) REFERENCES viajes(id) ON DELETE CASCADE,
  FOREIGN KEY (pasajero_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  INDEX idx_pasajero_estado (pasajero_id, estado),
  INDEX idx_codigo_reserva (codigo_reserva),
  INDEX idx_fecha_reserva (fecha_reserva)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Caracteristicas:**
- Codigo de reserva unico
- Control de estado de reserva
- Puntos de recogida personalizados

#### Tabla: pagos
Procesamiento de pagos

```sql
CREATE TABLE pagos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reserva_id INT NOT NULL,
  monto DECIMAL(10,2) NOT NULL,
  metodo_pago ENUM('efectivo','nequi','daviplata','tarjeta') NOT NULL,
  estado ENUM('pendiente','completado','fallido','reembolsado') DEFAULT 'pendiente',
  referencia_transaccion VARCHAR(100),
  fecha_pago TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reserva_id) REFERENCES reservas(id) ON DELETE CASCADE,
  INDEX idx_reserva_estado (reserva_id, estado),
  INDEX idx_referencia (referencia_transaccion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### Tabla: valoraciones
Sistema de calificaciones

```sql
CREATE TABLE valoraciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  viaje_id INT NOT NULL,
  conductor_id INT NOT NULL,
  pasajero_id INT NOT NULL,
  calificacion INT CHECK (calificacion BETWEEN 1 AND 5),
  comentario TEXT,
  fecha_valoracion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (viaje_id) REFERENCES viajes(id) ON DELETE CASCADE,
  FOREIGN KEY (conductor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (pasajero_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  UNIQUE KEY unique_valoracion (viaje_id, pasajero_id),
  INDEX idx_conductor_calificacion (conductor_id, calificacion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 6.3 Vistas SQL Optimizadas

#### Vista: vista_reservas_pasajeros

```sql
CREATE VIEW vista_reservas_pasajeros AS
SELECT
    r.id,
    r.viaje_id,
    r.pasajero_id,
    r.cantidad_asientos,
    r.precio_total,
    r.codigo_reserva,
    r.metodo_pago,
    r.estado,
    r.fecha_reserva,
    r.punto_recogida,
    r.notas,
    v.origen,
    v.destino,
    v.fecha_viaje,
    v.hora_salida,
    v.precio_por_asiento AS precio,
    v.estado AS estado_viaje,
    u.nombre AS conductor_nombre,
    u.telefono AS conductor_telefono,
    u.foto_perfil AS conductor_foto,
    ve.marca,
    ve.modelo,
    ve.placa,
    ve.color,
    (SELECT AVG(calificacion)
     FROM valoraciones
     WHERE conductor_id = v.conductor_id) AS calificacion_conductor
FROM reservas r
JOIN viajes v ON r.viaje_id = v.id
JOIN usuarios u ON v.conductor_id = u.id
LEFT JOIN vehiculos ve ON v.vehiculo_id = ve.id;
```

---

## 7. Documentacion de la API

### 7.1 Informacion General

**Base URL:** `https://conectaruta.app/api/v1`

**Autenticacion:** JWT Bearer Token

**Formato:** JSON

**Codificacion:** UTF-8

### 7.2 Endpoints de Autenticacion

#### POST /api/v1/auth/login
Iniciar sesion de usuario

**Request:**
```json
{
  "email": "usuario@ejemplo.com",
  "password": "password123",
  "csrf_token": "abc123def456"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "user": {
      "id": 123,
      "nombre": "Maria Garcia",
      "email": "maria@ejemplo.com",
      "tipo_usuario": "pasajero"
    },
    "expires_in": 7200
  }
}
```

#### POST /api/v1/auth/register
Registro de nuevo usuario

**Request:**
```json
{
  "nombre": "Juan Perez",
  "apellido": "Lopez",
  "email": "juan@ejemplo.com",
  "telefono": "3001234567",
  "password": "password123",
  "confirmar_password": "password123",
  "tipo_usuario": "conductor",
  "csrf_token": "abc123def456"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Usuario registrado exitosamente",
  "data": {
    "id": 124,
    "email": "juan@ejemplo.com",
    "verificacion_enviada": true
  }
}
```

### 7.3 Endpoints de Viajes

#### GET /api/v1/trips
Buscar viajes disponibles

**Query Parameters:**
- `origen`: Ciudad de origen (requerido)
- `destino`: Ciudad de destino (requerido)
- `fecha`: Fecha del viaje YYYY-MM-DD (requerido)
- `pasajeros`: Numero de pasajeros (default: 1)
- `precio_min`: Precio minimo
- `precio_max`: Precio maximo
- `pagina`: Numero de pagina (default: 1)
- `limite`: Resultados por pagina (default: 20)

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "viajes": [
      {
        "id": 456,
        "conductor": {
          "id": 789,
          "nombre": "Pedro Martinez",
          "calificacion": 4.8,
          "foto": "url_foto.jpg"
        },
        "vehiculo": {
          "marca": "Toyota",
          "modelo": "Corolla",
          "placa": "ABC123",
          "color": "Gris"
        },
        "origen": "San Estanislao",
        "destino": "Cartagena",
        "fecha_viaje": "2025-11-15",
        "hora_salida": "08:00:00",
        "precio_por_asiento": 15000,
        "asientos_disponibles": 3,
        "asientos_totales": 4
      }
    ],
    "total": 15,
    "pagina": 1,
    "total_paginas": 2
  }
}
```

#### POST /api/v1/trips
Crear nuevo viaje (solo conductores)

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request:**
```json
{
  "vehiculo_id": 123,
  "origen": "San Estanislao",
  "destino": "Cartagena",
  "fecha_viaje": "2025-11-15",
  "hora_salida": "08:00",
  "precio_por_asiento": 15000,
  "asientos_totales": 4,
  "descripcion": "Viaje directo, con aire acondicionado",
  "puntos_recogida": ["Parque principal", "Terminal"]
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "message": "Viaje creado exitosamente",
  "data": {
    "id": 789,
    "codigo_viaje": "VJ-2025-789",
    "estado": "activo"
  }
}
```

### 7.4 Endpoints de Reservas

#### POST /api/v1/reservations
Crear nueva reserva

**Request:**
```json
{
  "viaje_id": 456,
  "cantidad_asientos": 2,
  "punto_recogida": "Parque principal de San Estanislao",
  "notas": "Llevare una maleta pequeña",
  "metodo_pago": "tarjeta"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "data": {
    "reserva_id": 789,
    "codigo_reserva": "CR-ABC123DEF",
    "viaje": {
      "id": 456,
      "origen": "San Estanislao",
      "destino": "Cartagena",
      "fecha": "2025-11-15",
      "hora": "08:00"
    },
    "resumen": {
      "cantidad_asientos": 2,
      "precio_unitario": 15000,
      "subtotal": 30000,
      "comision_servicio": 1500,
      "total": 31500
    },
    "estado": "pendiente_pago",
    "expiracion_pago": "2025-11-11T10:30:00Z"
  }
}
```

#### GET /api/v1/reservations
Listar reservas del usuario

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "reservas": [
      {
        "id": 789,
        "codigo_reserva": "CR-ABC123DEF",
        "viaje": {
          "origen": "San Estanislao",
          "destino": "Cartagena",
          "fecha": "2025-11-15",
          "hora": "08:00"
        },
        "conductor": {
          "nombre": "Pedro Martinez",
          "telefono": "3012345678"
        },
        "estado": "confirmada",
        "fecha_reserva": "2025-11-10T15:30:00Z"
      }
    ]
  }
}
```

### 7.5 Endpoints de Pagos

#### POST /api/v1/payments/process
Procesar pago de reserva

**Request:**
```json
{
  "reserva_id": 789,
  "metodo_pago": "tarjeta",
  "datos_tarjeta": {
    "numero": "4111111111111111",
    "titular": "MARIA GARCIA",
    "mes": "12",
    "año": "2025",
    "cvv": "123"
  }
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "data": {
    "pago_id": "pay_123456789",
    "estado": "aprobado",
    "autorizacion": "123456",
    "comprobante_url": "https://conectaruta.app/comprobantes/CR-ABC123DEF.pdf"
  }
}
```

---

## 8. Guia de Instalacion

### 8.1 Requisitos del Sistema

#### Servidor de Produccion
- **PHP 8.1+** con extensiones:
  - PDO, OpenSSL, JSON, GD, cURL
  - Mbstring, Tokenizer, XML
- **MySQL 8.0+** o MariaDB 10.5+
- **Apache 2.4+** con mod_rewrite o **Nginx 1.18+**
- **2GB+ RAM**
- **10GB+ almacenamiento**

#### Desarrollo Local
- **XAMPP 8.0+** (recomendado)
- **Composer** para dependencias
- **Git** para control de versiones
- Navegador moderno actualizado

### 8.2 Instalacion Local (XAMPP)

#### Paso 1: Instalar XAMPP
1. Descargar desde https://www.apachefriends.org
2. Instalar en `C:\xampp` (Windows) o `/Applications/XAMPP` (macOS)
3. Iniciar Apache y MySQL desde XAMPP Control Panel

#### Paso 2: Clonar el Proyecto
```bash
cd C:\xampp\htdocs
git clone <repositorio-conectaruta> conectaruta
cd conectaruta
```

#### Paso 3: Configurar Base de Datos
1. Acceder a phpMyAdmin: http://localhost/phpmyadmin
2. Crear base de datos:
```sql
CREATE DATABASE conectaruta 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;
```
3. Importar estructura:
```bash
mysql -u root conectaruta < 02_basedatos/estructura.sql
```

#### Paso 4: Configurar Variables de Entorno
```bash
# Copiar archivo de entorno
cp .env.example .env

# Editar .env con tus configuraciones
DB_HOST=localhost
DB_NAME=conectaruta
DB_USER=root
DB_PASSWORD=
APP_URL=http://localhost/conectaruta
APP_ENV=development
ENCRYPTION_KEY=tu_clave_secreta_aqui
```

#### Paso 5: Instalar Dependencias
```bash
composer install
```

#### Paso 6: Configurar Permisos
```bash
# Windows (como administrador en CMD)
icacls "08_publico/subidas" /grant Everyone:(OI)(CI)F
icacls "09_registros" /grant Everyone:(OI)(CI)F

# macOS/Linux
chmod -R 755 08_publico/subidas/
chmod -R 755 09_registros/
```

#### Paso 7: Acceder a la Aplicacion
Abrir navegador: http://localhost/conectaruta

**Credenciales de prueba:**
- Email: admin@conectaruta.com
- Password: admin123

### 8.3 Despliegue con Docker

#### Dockerfile
```dockerfile
FROM php:8.1-apache

# Instalar extensiones PHP
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Habilitar mod_rewrite
RUN a2enmod rewrite

# Copiar proyecto
COPY . /var/www/html/

# Permisos
RUN chown -R www-data:www-data /var/www/html/
RUN chmod -R 755 /var/www/html/

EXPOSE 80
```

#### docker-compose.yml
```yaml
version: '3.8'

services:
  app:
    build: .
    ports:
      - "8080:80"
    environment:
      - DB_HOST=db
      - DB_NAME=conectaruta
      - DB_USER=root
      - DB_PASSWORD=rootpass
    depends_on:
      - db
    volumes:
      - ./08_publico/subidas:/var/www/html/08_publico/subidas
      - ./09_registros:/var/www/html/09_registros

  db:
    image: mysql:8.0
    environment:
      - MYSQL_ROOT_PASSWORD=rootpass
      - MYSQL_DATABASE=conectaruta
    volumes:
      - mysql_data:/var/lib/mysql
      - ./02_basedatos/estructura.sql:/docker-entrypoint-initdb.d/init.sql
    ports:
      - "3306:3306"

volumes:
  mysql_data:
```

#### Ejecutar
```bash
docker-compose up -d
```

Acceder: http://localhost:8080

### 8.4 Configuracion de Produccion

#### Nginx Configuration
```nginx
server {
    listen 80;
    server_name conectaruta.ejemplo.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name conectaruta.ejemplo.com;

    ssl_certificate /etc/ssl/certs/conectaruta.crt;
    ssl_certificate_key /etc/ssl/private/conectaruta.key;

    root /var/www/conectaruta;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }

    location ~ /\. {
        deny all;
    }
}
```

#### SSL con Let's Encrypt
```bash
# Instalar Certbot
sudo apt-get install certbot python3-certbot-nginx

# Obtener certificado
sudo certbot --nginx -d conectaruta.ejemplo.com

# Renovacion automatica
sudo crontab -e
# Agregar: 0 12 * * * /usr/bin/certbot renew --quiet
```

---

## 9. Manual de Usuario

### 9.1 Guia para Pasajeros

#### Registro en la Plataforma
1. Visitar https://conectaruta.app
2. Clic en "Registrarse"
3. Completar formulario:
   - Nombre completo
   - Email valido
   - Telefono celular
   - Contraseña segura (min 8 caracteres)
4. Verificar email
5. Completar perfil

#### Buscar un Viaje
1. Iniciar sesion
2. En el buscador principal:
   - **Origen**: Ciudad de salida
   - **Destino**: Ciudad de llegada
   - **Fecha**: Cuando viajas
   - **Pasajeros**: Cuantos viajan
3. Clic en "Buscar Viajes"
4. Revisar resultados disponibles

#### Reservar un Cupo
1. Seleccionar viaje preferido
2. Revisar detalles:
   - Informacion del conductor
   - Calificacion y comentarios
   - Vehiculo y comodidades
   - Precio y horario
3. Completar datos de reserva:
   - Cantidad de asientos
   - Punto de recogida
   - Notas adicionales
4. Seleccionar metodo de pago
5. Confirmar reserva

#### Metodos de Pago

**Tarjeta de Credito/Debito:**
- Pago seguro con 3D Secure
- Hasta 36 cuotas
- Confirmacion inmediata

**Nequi/Daviplata:**
- Escanear codigo QR
- Pago instantaneo
- Sin comisiones adicionales

**Efectivo:**
- Pagar directamente al conductor
- Confirmar pago en la app
- Recibo digital

#### Dia del Viaje
1. Llegar 10 minutos antes al punto de recogida
2. Tener codigo de reserva listo
3. Contactar conductor si es necesario
4. Presentar identificacion si se solicita
5. Disfrutar el viaje

#### Calificar el Servicio
1. Recibir notificacion al finalizar viaje
2. Calificar conductor (1-5 estrellas)
3. Dejar comentario (opcional)
4. Enviar calificacion

### 9.2 Guia para Conductores

#### Registro como Conductor
1. Registrarse en la plataforma
2. Seleccionar "Soy conductor"
3. Subir documentos requeridos:
   - Licencia de conduccion vigente
   - Tarjeta de propiedad del vehiculo
   - SOAT vigente
   - Tecnomecanica vigente
   - Cedula de ciudadania
4. Esperar verificacion (24-48 horas)
5. Recibir confirmacion por email

#### Registrar Vehiculo
1. Acceder a "Mis Vehiculos"
2. Clic en "Agregar Vehiculo"
3. Completar informacion:
   - Placa
   - Marca y modelo
   - Año
   - Color
   - Numero de asientos
4. Subir fotos del vehiculo
5. Guardar informacion

#### Crear un Viaje
1. Ir a "Crear Viaje"
2. Seleccionar vehiculo
3. Completar informacion:
   - Origen y destino
   - Fecha y hora de salida
   - Precio por asiento
   - Puntos de recogida opcionales
   - Descripcion del viaje
4. Publicar viaje
5. Esperar reservas

#### Gestionar Reservas
1. Ver notificaciones de nuevas reservas
2. Revisar perfil de pasajeros
3. Aceptar o rechazar solicitudes
4. Contactar pasajeros confirmados
5. Coordinar puntos de recogida

#### Durante el Viaje
1. Verificar codigos de reserva
2. Confirmar identidad de pasajeros
3. Iniciar viaje en la app
4. Mantener comunicacion
5. Completar viaje al llegar

#### Recibir Pagos
1. Ver resumen de ganancias en el dashboard
2. Solicitar retiro de fondos
3. Elegir metodo de retiro:
   - Transferencia bancaria
   - Nequi/Daviplata
4. Procesar en 1-3 dias habiles

### 9.3 Panel de Administrador

#### Funciones Principales
- Gestion de usuarios
- Monitoreo de viajes en tiempo real
- Gestion de pagos y comisiones
- Reportes y estadisticas
- Configuracion del sistema

#### Dashboard Principal
- Metricas clave en tiempo real
- Graficos de actividad
- Viajes activos en mapa
- Alertas y notificaciones

---

## 10. Seguridad y Cumplimiento

### 10.1 Medidas de Seguridad Implementadas

#### Encriptacion de Datos
- **AES-256-GCM** para datos sensibles
- **HTTPS/TLS 1.3** para comunicaciones
- **Hashing BCrypt** para contraseñas
- **Tokens JWT** con firma HMAC-SHA256

#### Proteccion contra Ataques
- **CSRF Protection** en todos los formularios
- **SQL Injection Prevention** con PDO preparado
- **XSS Protection** con sanitizacion de entradas
- **Rate Limiting** para prevenir abusos
- **Validacion de entrada** con whitelist

#### Autenticacion y Autorizacion
- Sistema de roles multinivel
- Control de acceso basado en permisos
- Sesiones seguras con tokens
- Expiracion automatica de sesiones
- Verificacion de dos factores (opcional)

### 10.2 Politica de Privacidad

#### Datos Recopilados
- Informacion personal basica
- Datos de contacto
- Informacion de viajes
- Historial de transacciones
- Datos de geolocalizacion (durante viajes)

#### Uso de Datos
- Facilitar reservas y viajes
- Procesamiento de pagos
- Comunicacion con usuarios
- Mejora del servicio
- Cumplimiento legal

#### Proteccion de Datos
- Almacenamiento seguro encriptado
- Acceso restringido por roles
- Backups automaticos diarios
- Politica de retencion de datos
- Derecho al olvido (GDPR compliant)

### 10.3 Cumplimiento Legal

#### Regulaciones
- GDPR (Proteccion de datos europea)
- Ley 1581 de 2012 (Proteccion datos Colombia)
- PCI DSS (Seguridad en pagos)
- Normativa de transporte colombiana

#### Documentos Legales
- Terminos y condiciones
- Politica de privacidad
- Politica de cookies
- Politica de cancelacion
- Acuerdo de usuario

---

## 11. Monitoreo y Analitica

### 11.1 Dashboard de Administracion

#### Metricas en Tiempo Real
- Usuarios activos online
- Viajes en curso
- Reservas del dia
- Ingresos del dia
- Tasa de conversion

#### Graficos y Estadisticas
- Crecimiento de usuarios
- Viajes por dia/semana/mes
- Rutas mas populares
- Horas pico de actividad
- Metodos de pago preferidos

### 11.2 Sistema de Alertas

#### Alertas Criticas
- Caida del servicio
- Error en procesamiento de pagos
- Brecha de seguridad
- Base de datos no disponible

#### Alertas de Advertencia
- Alto uso de recursos
- Disminucion en rendimiento
- Aumento de tasa de errores
- Problemas reportados por usuarios

### 11.3 KPIs del Negocio

#### Adquisicion
- Costo de adquisicion por usuario (CAC)
- Tasa de conversion de registro
- Fuentes de trafico efectivas

#### Retencion
- Usuarios activos diarios (DAU)
- Usuarios activos mensuales (MAU)
- Tasa de retencion mensual
- Tasa de abandono (churn)

#### Ingresos
- Valor de vida del cliente (LTV)
- Ingreso promedio por usuario (ARPU)
- Margen de ganancia
- Comisiones generadas

---

## 12. Plan de Escalabilidad

### 12.1 Crecimiento Esperado

#### Fase 1: Lanzamiento (Meses 1-6)
- Cobertura: San Estanislao - Cartagena
- Objetivo: 1,000 usuarios
- Viajes/mes: 2,000
- Ingresos/mes: $10M COP

#### Fase 2: Expansion Regional (Meses 7-12)
- Cobertura: 5 rutas en Bolivar
- Objetivo: 5,000 usuarios
- Viajes/mes: 10,000
- Ingresos/mes: $40M COP

#### Fase 3: Nacional (Año 2)
- Cobertura: 10 departamentos
- Objetivo: 50,000 usuarios
- Viajes/mes: 100,000
- Ingresos/mes: $300M COP

### 12.2 Optimizaciones Tecnicas

#### Base de Datos
- Implementar cache con Redis
- Particionamiento de tablas grandes
- Indices adicionales optimizados
- Replicas de lectura

#### Infraestructura
- Migracion a cloud (AWS/GCP)
- Load balancing
- CDN para contenido estatico
- Auto-scaling

#### Codigo
- Lazy loading de recursos
- Minificacion de CSS/JS
- Compresion de imagenes
- Optimizacion de consultas

### 12.3 Nuevas Funcionalidades

#### Corto Plazo (3-6 meses)
- App movil nativa (iOS/Android)
- Sistema de referidos
- Programas de fidelizacion
- Chat en tiempo real mejorado

#### Mediano Plazo (6-12 meses)
- Integracion con transporte publico
- Viajes compartidos (carpooling)
- Sistema de suscripciones
- API publica para terceros

#### Largo Plazo (1-2 años)
- Expansion internacional
- Servicios de encomiendas
- Vehiculos electricos
- Integracion con apps de turismo

---

## 13. Soporte y Mantenimiento

### 13.1 Canales de Soporte

#### Para Usuarios
- **Email**: soporte@conectaruta.app
- **Chat en vivo**: Lun-Vie 8AM-6PM
- **Telefono**: +57 300 123 4567
- **WhatsApp**: +57 300 123 4567
- **Centro de ayuda**: https://ayuda.conectaruta.app

#### Para Emergencias
- **Linea 24/7**: +57 300 999 8888
- Solo para incidentes durante viajes

### 13.2 Mantenimiento Programado

#### Backups
- **Diarios**: Base de datos completa (3AM)
- **Semanales**: Archivos del sistema
- **Mensuales**: Backup completo offsite

#### Actualizaciones
- **Menores**: Cada 2 semanas
- **Mayores**: Cada 3 meses
- **Seguridad**: Inmediatas cuando sea necesario

### 13.3 Procedimientos de Emergencia

#### Caida del Servicio
1. Notificacion automatica al equipo tecnico
2. Diagnostico del problema
3. Activacion de servidor de respaldo
4. Comunicado a usuarios
5. Resolucion y post-mortem

#### Brecha de Seguridad
1. Aislamiento inmediato del sistema afectado
2. Analisis forense
3. Notificacion a usuarios afectados
4. Implementacion de parches
5. Auditoria completa

---

## 14. Conclusiones

### 14.1 Fortalezas del Sistema

- ✅ Arquitectura robusta y escalable
- ✅ Seguridad empresarial implementada
- ✅ Experiencia de usuario intuitiva
- ✅ Modelo de negocio sostenible
- ✅ Tecnologia moderna y actualizada

### 14.2 Impacto Esperado

**Social:**
- Democratizacion del acceso al transporte
- Inclusion de poblaciones rurales
- Generacion de empleo formal

**Economico:**
- Formalizacion de economia informal
- Optimizacion de recursos
- Nuevas oportunidades de negocio

**Tecnologico:**
- Modernizacion del sector transporte
- Digitalizacion de servicios tradicionales
- Innovacion en movilidad

### 14.3 Vision a Futuro

ConectaRuta aspira a convertirse en la plataforma lider de transporte intermunicipal en Colombia, expandiendose posteriormente a nivel latinoamericano. La vision incluye:

- Integracion multimodal de transporte
- Sostenibilidad con vehiculos electricos
- Inteligencia artificial para optimizacion de rutas
- Ecosistema completo de movilidad

---

## 15. Anexos

### 15.1 Glosario de Terminos

- **API**: Application Programming Interface
- **JWT**: JSON Web Token
- **CRUD**: Create, Read, Update, Delete
- **MVC**: Model-View-Controller
- **REST**: Representational State Transfer
- **SSL/TLS**: Secure Sockets Layer / Transport Layer Security
- **PWA**: Progressive Web Application

### 15.2 Referencias

- Documentacion PHP: https://www.php.net/docs.php
- Documentacion MySQL: https://dev.mysql.com/doc/
- Bootstrap Documentation: https://getbootstrap.com/docs/
- Google Maps JS API Maps: https://Google Maps JS APIjs.com/reference.html

### 15.3 Contacto del Equipo

**Desarrollo:**
- Email: dev@conectaruta.app
- GitHub: github.com/conectaruta

**Soporte:**
- Email: soporte@conectaruta.app
- Tel: +57 300 123 4567

**Comercial:**
- Email: comercial@conectaruta.app
- Tel: +57 300 456 7890

---

---

## 16. Equipo de Desarrollo

### 16.1 Integrantes del Proyecto

**Equipo ConectaRuta 2025**

- **Jeiver Alfaro** - Desarrollador Full Stack
- **Sara Moreno** - Desarrolladora Frontend & UX/UI
- **Alvaro** - Desarrollador Backend & Base de Datos
- **Diego** - Arquitecto de Software & DevOps

### 16.2 Roles y Responsabilidades

| Integrante | Rol Principal | Responsabilidades |
|------------|---------------|-------------------|
| Jeiver Alfaro | Full Stack Developer | Desarrollo completo de funcionalidades, integracion frontend-backend |
| Sara Moreno | Frontend & UX/UI | Diseño de interfaces, experiencia de usuario, responsive design |
| Alvaro | Backend & Database | Logica de negocio, base de datos, optimizacion de consultas |
| Diego | Software Architect | Arquitectura del sistema, despliegue, infraestructura |

### 16.3 Contribuciones

**Jeiver Alfaro:**
- Sistema de autenticacion y autorizacion
- Integracion de APIs de pago
- Desarrollo de modulos principales

**Sara Moreno:**
- Diseño completo de la interfaz
- Implementacion de vistas responsivas
- Experiencia de usuario optimizada

**Alvaro:**
- Diseño de base de datos
- Desarrollo de API REST
- Optimizacion de rendimiento

**Diego:**
- Arquitectura del sistema
- Configuracion de servidores
- Sistema de monitoreo y seguridad

---

**Documento creado el: Noviembre 2025**
**Version: 1.0**
**Ultima actualizacion: 16/11/2025**

**Elaborado por:**
- Jeiver Alfaro
- Sara Moreno
- Alvaro
- Diego

---

🚀 **ConectaRuta - Conectando personas, transformando vidas** 💙💛❤️---

## Estado actual (implementado)
- Polling en vivo: pasajero refresca conductores cada ~3 s y la búsqueda insiste hasta 30 s.
- Conductor envía posición cada pocos segundos cuando el GPS está activo; botón "Estoy disponible" marca en_linea=1 y guarda lat/long.
- Solicitudes: pasajero elige conductor y envía; conductor recibe en su panel y puede aceptar.
- Despliegue Cloud Run operativo con Cloud SQL (conector /cloudsql/...) y variables de entorno documentadas.
- Autenticación local y con Google OAuth; login/registro funcionando en Cloud Run.

### Actualizaciones recientes
- Mapa migrado a **Google Maps JS API + Places** (sin Leaflet).
- Asistente de ayuda **Vex Tex** integrado para guiar al usuario (voz/texto) en la navegación y flujo de búsqueda/reserva.
---

## Guía académica (cierre de semestre)
**Objetivo general:** entregar un software funcional que evidencie lógica, programación, interfaces, pruebas y documentación.

**Duración:** 3 a 4 semanas.
**Trabajo en equipo:** 2 a 4 integrantes (roles sugeridos: programación, diseño, documentación, pruebas).

**Fases y entregables**
- Fase 1 (29 sep - 3 oct): Definición del problema. Entregable: presentación con problema, objetivo general/específicos y funcionalidades.
- Fase 2 (6 - 10 oct): Diseño. Entregable: mockups + diagrama de clases UML + lenguaje elegido.
- Fase 3 (20 - 24 oct): Desarrollo. Entregable: código documentado + versión funcional (parcial 2).
- Fase 4 (fecha a definir): Pruebas. Entregable: bitácora de pruebas con evidencias.
- Fase 5 (tercer parcial): Documentación y presentación. Entregables: informe PDF/presentación, código organizado, evidencias para feria.

**Evaluación sugerida**
- Claridad problema/objetivo: 10%
- Diseño (interfaz, lógica): 15%
- Funcionamiento: 25%
- Creatividad y utilidad: 20%
- Documentación y presentación: 20%
- Trabajo colaborativo/seguimiento: 10%
- Total: 100%



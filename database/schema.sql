-- -------------------------------------------------------------
-- ESQUEMA DE BASE DE DATOS PARA SISTEMA DE LABORATORIO CLÍNICO
-- Optimizado para PostgreSQL - Versión Evolucionada
-- -------------------------------------------------------------

-- 1. TIPOS ENUMERADOS
CREATE TYPE tipo_item AS ENUM ('perfil', 'examen', 'seccion', 'parametro');
CREATE TYPE estado_orden AS ENUM ('pendiente', 'en_proceso', 'validado', 'entregado', 'anulado');
CREATE TYPE tipo_dato_parametro AS ENUM ('numerico', 'texto', 'booleano', 'seleccion', 'formula');

-- 2. IDENTIDAD Y ACCESO
CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    nombre_usuario VARCHAR(50) UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    rol VARCHAR(20) NOT NULL,
    activo BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. MAESTROS
CREATE TABLE pacientes (
    id SERIAL PRIMARY KEY,
    nombres VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    fecha_nacimiento DATE NOT NULL,
    genero CHAR(1) CHECK (genero IN ('M', 'F')),
    dui VARCHAR(20) UNIQUE,
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE doctores (
    id SERIAL PRIMARY KEY,
    nombre_doctor VARCHAR(150) NOT NULL,
    jvpm VARCHAR(20),
    comision_porcentaje DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. EL NUEVO CATÁLOGO DINÁMICO
CREATE TABLE items_catalogo (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    tipo tipo_item NOT NULL, -- Aquí definimos si es 'perfil' o 'examen'
    precio DECIMAL(10,2) DEFAULT 0.00,
    codigo_interno VARCHAR(20),
    activo BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ESTA ES LA TABLA QUE RESUELVE TU DUDA DE LOS PERFILES
-- Permite que un Examen pertenezca a varios Perfiles (Muchos a Muchos)
CREATE TABLE perfil_contenido (
    perfil_id INTEGER REFERENCES items_catalogo(id) ON DELETE CASCADE,
    examen_id INTEGER REFERENCES items_catalogo(id) ON DELETE CASCADE,
    PRIMARY KEY (perfil_id, examen_id)
);

-- Relación jerárquica interna (Para Secciones y Parámetros dentro de un Examen)
CREATE TABLE estructura_examen (
    id SERIAL PRIMARY KEY,
    examen_id INTEGER REFERENCES items_catalogo(id) ON DELETE CASCADE, -- El examen "padre"
    parent_id INTEGER REFERENCES estructura_examen(id), -- Para secciones (ej: Examen Físico)
    nombre VARCHAR(150) NOT NULL,
    tipo tipo_item NOT NULL CHECK (tipo IN ('seccion', 'parametro')),
    orden INTEGER DEFAULT 0
);

-- 5. CONFIGURACIÓN TÉCNICA
CREATE TABLE parametros_config (
    id SERIAL PRIMARY KEY,
    estructura_id INTEGER UNIQUE REFERENCES estructura_examen(id) ON DELETE CASCADE,
    unidad_medida VARCHAR(20),
    rango_referencia_texto TEXT,
    tipo_dato tipo_dato_parametro DEFAULT 'numerico',
    opciones_seleccion JSONB, -- ['Amarillo', 'Pajizo']
    formula TEXT,
    decimales INTEGER DEFAULT 2
);

-- 6. TRANSACCIONAL
CREATE TABLE ordenes (
    id SERIAL PRIMARY KEY,
    paciente_id INTEGER NOT NULL REFERENCES pacientes(id),
    doctor_id INTEGER REFERENCES doctores(id),
    usuario_id INTEGER NOT NULL REFERENCES usuarios(id),
    codigo_orden VARCHAR(20) UNIQUE NOT NULL,
    total_neto DECIMAL(10,2) NOT NULL,
    estado estado_orden DEFAULT 'pendiente',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE orden_detalles (
    id SERIAL PRIMARY KEY,
    orden_id INTEGER NOT NULL REFERENCES ordenes(id) ON DELETE CASCADE,
    item_id INTEGER NOT NULL REFERENCES items_catalogo(id), -- Puede ser Examen o Perfil
    precio_aplicado DECIMAL(10,2) NOT NULL
);

CREATE TABLE resultados (
    id SERIAL PRIMARY KEY,
    orden_id INTEGER NOT NULL REFERENCES ordenes(id) ON DELETE CASCADE,
    estructura_id INTEGER NOT NULL REFERENCES estructura_examen(id),
    valor_resultado TEXT,
    alerta_fuera_rango BOOLEAN DEFAULT false,
    validado_por INTEGER REFERENCES usuarios(id),
    fecha_resultado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. BACTERIOLOGÍA (Tablas de apoyo)
CREATE TABLE antibioticos (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    activo BOOLEAN DEFAULT true
);

CREATE TABLE resultados_antibiograma (
    id SERIAL PRIMARY KEY,
    resultado_id INTEGER NOT NULL REFERENCES resultados(id) ON DELETE CASCADE,
    antibiotico_id INTEGER NOT NULL REFERENCES antibioticos(id),
    sensibilidad CHAR(1) CHECK (sensibilidad IN ('S', 'I', 'R'))
);
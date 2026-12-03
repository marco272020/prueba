CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  correo VARCHAR(150) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL,
  rol ENUM('coordinador','vinculacion','administracion','docente','alumno') NOT NULL,
  permisos TEXT NULL COMMENT 'JSON con paginas permitidas; NULL = todas las del rol',
  matricula VARCHAR(20) NULL UNIQUE,
  grupo_id INT NULL,
  es_tutor TINYINT NOT NULL DEFAULT 0 COMMENT 'alumno autorizado a dar tutorias',
  cuota_tutorias INT NOT NULL DEFAULT 0 COMMENT 'horas por semana',
  telefono VARCHAR(20) NULL,
  activo TINYINT NOT NULL DEFAULT 1,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE tokens (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  hash CHAR(64) NOT NULL UNIQUE,
  expira DATETIME NOT NULL,
  usado TINYINT NOT NULL DEFAULT 0,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE intentos_login (
  id INT AUTO_INCREMENT PRIMARY KEY,
  correo VARCHAR(150) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (correo, fecha), INDEX (ip, fecha)
) ENGINE=InnoDB;

CREATE TABLE auditoria (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NULL,
  accion VARCHAR(80) NOT NULL,
  detalle VARCHAR(500) NOT NULL DEFAULT '',
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE cola_correos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  para VARCHAR(150) NOT NULL,
  asunto VARCHAR(200) NOT NULL,
  cuerpo TEXT NOT NULL,
  estado ENUM('pendiente','enviado','error') NOT NULL DEFAULT 'pendiente',
  intentos INT NOT NULL DEFAULT 0,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE periodos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  activo TINYINT NOT NULL DEFAULT 0,
  publicado TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;
CREATE TABLE materias (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE grupos (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(40) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE aulas (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(40) NOT NULL UNIQUE) ENGINE=InnoDB;
CREATE TABLE bloques (id INT AUTO_INCREMENT PRIMARY KEY, inicio TIME NOT NULL UNIQUE, fin TIME NOT NULL) ENGINE=InnoDB;
ALTER TABLE usuarios ADD FOREIGN KEY (grupo_id) REFERENCES grupos(id);

CREATE TABLE disponibilidad (
  periodo_id INT NOT NULL, docente_id INT NOT NULL, dia TINYINT NOT NULL, bloque_id INT NOT NULL,
  PRIMARY KEY (periodo_id, docente_id, dia, bloque_id),
  FOREIGN KEY (periodo_id) REFERENCES periodos(id),
  FOREIGN KEY (docente_id) REFERENCES usuarios(id),
  FOREIGN KEY (bloque_id) REFERENCES bloques(id)
) ENGINE=InnoDB;

CREATE TABLE horarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  periodo_id INT NOT NULL, dia TINYINT NOT NULL, bloque_id INT NOT NULL,
  docente_id INT NOT NULL, materia_id INT NOT NULL, grupo_id INT NOT NULL, aula_id INT NOT NULL,
  UNIQUE KEY choque_docente (periodo_id, dia, bloque_id, docente_id),
  UNIQUE KEY choque_aula (periodo_id, dia, bloque_id, aula_id),
  UNIQUE KEY choque_grupo (periodo_id, dia, bloque_id, grupo_id),
  FOREIGN KEY (periodo_id) REFERENCES periodos(id),
  FOREIGN KEY (bloque_id) REFERENCES bloques(id),
  FOREIGN KEY (docente_id) REFERENCES usuarios(id),
  FOREIGN KEY (materia_id) REFERENCES materias(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id),
  FOREIGN KEY (aula_id) REFERENCES aulas(id)
) ENGINE=InnoDB;

CREATE TABLE actividades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  docente_id INT NOT NULL, materia_id INT NOT NULL, grupo_id INT NOT NULL,
  tipo ENUM('tarea','proyecto','parcial') NOT NULL DEFAULT 'tarea',
  titulo VARCHAR(150) NOT NULL, descripcion TEXT NOT NULL, rubrica TEXT NOT NULL,
  limite DATETIME NOT NULL,
  FOREIGN KEY (docente_id) REFERENCES usuarios(id),
  FOREIGN KEY (materia_id) REFERENCES materias(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id)
) ENGINE=InnoDB;

CREATE TABLE entregas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  actividad_id INT NOT NULL, alumno_id INT NOT NULL,
  archivo VARCHAR(80) NOT NULL, nombre_original VARCHAR(200) NOT NULL,
  fecha DATETIME NOT NULL,
  UNIQUE (actividad_id, alumno_id),
  FOREIGN KEY (actividad_id) REFERENCES actividades(id),
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE calificaciones (
  actividad_id INT NOT NULL, alumno_id INT NOT NULL,
  nota DECIMAL(4,1) NOT NULL, comentario VARCHAR(300) NOT NULL DEFAULT '',
  PRIMARY KEY (actividad_id, alumno_id),
  FOREIGN KEY (actividad_id) REFERENCES actividades(id),
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE proyectos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL, titulo VARCHAR(150) NOT NULL, descripcion TEXT NOT NULL,
  estado ENUM('idea','en_proceso','terminado') NOT NULL DEFAULT 'idea',
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE tutorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  docente_id INT NOT NULL, alumno_id INT NOT NULL, fecha DATE NOT NULL, bloque_id INT NOT NULL,
  tema VARCHAR(200) NOT NULL,
  estado ENUM('solicitada','confirmada','validada','cancelada') NOT NULL DEFAULT 'solicitada',
  ocupado TINYINT NULL DEFAULT 1 COMMENT 'NULL al cancelar: libera el bloque',
  UNIQUE KEY choque_tutor (docente_id, fecha, bloque_id, ocupado),
  UNIQUE KEY choque_alumno (alumno_id, fecha, bloque_id, ocupado),
  FOREIGN KEY (docente_id) REFERENCES usuarios(id),
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id),
  FOREIGN KEY (bloque_id) REFERENCES bloques(id)
) ENGINE=InnoDB;

CREATE TABLE avisos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  autor_id INT NOT NULL,
  tipo ENUM('beca','programa','evento','operativo','mantenimiento','torneo') NOT NULL,
  titulo VARCHAR(150) NOT NULL, contenido TEXT NOT NULL,
  cierra DATE NULL, abierto TINYINT NOT NULL DEFAULT 1,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (autor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE eventos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  tipo ENUM('examen','entrega','inhabil','evento') NOT NULL,
  inicio DATE NOT NULL, fin DATE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE servicio_social (
  alumno_id INT PRIMARY KEY,
  meta INT NOT NULL DEFAULT 480,
  titulacion ENUM('sin_iniciar','documentos','en_revision','aprobado','titulado') NOT NULL DEFAULT 'sin_iniciar',
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE reportes_servicio (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL, mes CHAR(7) NOT NULL, horas INT NOT NULL, descripcion VARCHAR(500) NOT NULL,
  estado ENUM('pendiente','validado','rechazado') NOT NULL DEFAULT 'pendiente',
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE tiendas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL, descripcion VARCHAR(500) NOT NULL,
  estado ENUM('pendiente','activa','rechazada') NOT NULL DEFAULT 'pendiente',
  motivo VARCHAR(300) NOT NULL DEFAULT '',
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tienda_id INT NOT NULL, nombre VARCHAR(100) NOT NULL,
  precio DECIMAL(10,2) NOT NULL, existencias INT NOT NULL, activo TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (tienda_id) REFERENCES tiendas(id)
) ENGINE=InnoDB;

CREATE TABLE carteras (
  usuario_id INT PRIMARY KEY, saldo DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL, monto DECIMAL(10,2) NOT NULL, concepto VARCHAR(200) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE pedidos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  alumno_id INT NOT NULL, tienda_id INT NOT NULL, total DECIMAL(10,2) NOT NULL,
  recoger DATETIME NOT NULL,
  estado ENUM('pagado','listo','entregado','cancelado') NOT NULL DEFAULT 'pagado',
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (alumno_id) REFERENCES usuarios(id),
  FOREIGN KEY (tienda_id) REFERENCES tiendas(id)
) ENGINE=InnoDB;

CREATE TABLE pedido_detalle (
  pedido_id INT NOT NULL, producto_id INT NOT NULL, cantidad INT NOT NULL, precio DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (pedido_id, producto_id),
  FOREIGN KEY (pedido_id) REFERENCES pedidos(id),
  FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

CREATE TABLE fondos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('ingreso','egreso','presupuesto') NOT NULL,
  concepto VARCHAR(200) NOT NULL, monto DECIMAL(10,2) NOT NULL, fecha DATE NOT NULL
) ENGINE=InnoDB;

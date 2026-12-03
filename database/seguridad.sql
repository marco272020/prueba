CREATE TABLE IF NOT EXISTS alertas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(80) NOT NULL,
  gravedad ENUM('baja','media','alta','critica') NOT NULL,
  detalle VARCHAR(400) NOT NULL,
  usuario_id INT NULL, ip VARCHAR(45) NOT NULL,
  veces INT NOT NULL DEFAULT 1, atendida TINYINT NOT NULL DEFAULT 0,
  fecha DATETIME NOT NULL,
  INDEX (atendida, fecha),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS eventos_seguridad (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(40) NOT NULL, clave VARCHAR(150) NOT NULL, fecha DATETIME NOT NULL,
  INDEX (tipo, clave, fecha)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS equipos (
  usuario_id INT NOT NULL, huella CHAR(64) NOT NULL, fecha DATETIME NOT NULL,
  PRIMARY KEY (usuario_id, huella),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sistema (
  clave VARCHAR(40) PRIMARY KEY, valor VARCHAR(400) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS carreras (
  id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS documentos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tipo ENUM('aviso','actividad','servicio','titulacion','biblioteca') NOT NULL, ref_id INT NOT NULL,
  usuario_id INT NOT NULL, titulo VARCHAR(150) NOT NULL DEFAULT '',
  archivo VARCHAR(80) NOT NULL, nombre VARCHAR(200) NOT NULL, peso INT NOT NULL,
  publico ENUM('todos','alumnos','docentes','grupo') NOT NULL DEFAULT 'todos', grupo_id INT NULL,
  fecha DATETIME NOT NULL,
  INDEX (tipo, ref_id),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id)
) ENGINE=InnoDB;

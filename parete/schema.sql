-- parete/schema.sql
-- Tabella delle frasi della parete. È separata da "messaggi" (stampanti e
-- form di mondo a rotoli): le stampanti non la leggono mai e la parete non
-- legge mai "messaggi". Meglio ancora in un database tutto suo.
CREATE TABLE IF NOT EXISTS parete_frasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  text VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL,
  ip VARCHAR(45) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE INDEX idx_parete_frasi_ip_created_at ON parete_frasi (ip, created_at);

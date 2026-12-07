-- Xuxa Viagens & Excursões — banco de dados
-- Como usar: abra o phpMyAdmin (http://localhost/phpmyadmin) > aba "SQL" > cole este arquivo > Executar.

CREATE DATABASE IF NOT EXISTS xuxa_viagens
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE xuxa_viagens;

DROP TABLE IF EXISTS avaliacoes;
DROP TABLE IF EXISTS contatos;
DROP TABLE IF EXISTS excursoes;

CREATE TABLE excursoes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo       VARCHAR(120) NOT NULL,
  resumo       VARCHAR(255) NOT NULL,
  data_inicio  DATE NOT NULL,
  dias         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  preco        DECIMAL(10,2) NOT NULL,
  duracao      VARCHAR(80) NOT NULL,
  inclui       TEXT NOT NULL,              -- um item por linha
  imagem       VARCHAR(255) NOT NULL,      -- caminho dentro da pasta do site, ex.: img/ilha-do-mel.svg
  ativa        TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE avaliacoes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  excursao_id  INT UNSIGNED NOT NULL,
  nome         VARCHAR(80) NOT NULL,
  nota         TINYINT UNSIGNED NOT NULL,  -- 1 a 5
  comentario   VARCHAR(500) NOT NULL,
  criada_em    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_aval_exc FOREIGN KEY (excursao_id) REFERENCES excursoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE contatos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nome          VARCHAR(100) NOT NULL,
  telefone      VARCHAR(20)  NOT NULL,
  email         VARCHAR(150) NULL,
  excursao_id   INT UNSIGNED NULL,
  pessoas       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  mensagem      VARCHAR(1000) NULL,
  canal         VARCHAR(10) NOT NULL,      -- 'whatsapp' ou 'email'
  email_enviado TINYINT(1) NOT NULL DEFAULT 0,
  criado_em     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_cont_exc FOREIGN KEY (excursao_id) REFERENCES excursoes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Excursões (as mesmas do site original)
INSERT INTO excursoes (titulo, resumo, data_inicio, dias, preco, duracao, inclui, imagem) VALUES
('Ilha do Mel',
 'Passeio de um dia com travessia de barco incluída e tempo livre nas praias.',
 '2026-10-18', 1, 180.00, '1 dia (saída e retorno no mesmo dia)',
 'Ônibus ida e volta\nTravessia de barco\nSeguro viagem',
 'img/ilha-do-mel.svg'),
('Cachoeiras de Ponta Grossa',
 'Roteiro por três cachoeiras com paradas para banho e fotos.',
 '2026-11-08', 1, 150.00, '1 dia',
 'Ônibus ida e volta\nGuia local\nLanche de trilha',
 'img/cachoeiras.svg'),
('Fim de semana na Serra',
 'Passeio de dois dias com hospedagem incluída e visita a vinícolas.',
 '2026-11-21', 2, 420.00, '2 dias / 1 noite',
 'Ônibus\nHospedagem em pousada\nCafé da manhã\nVisita guiada',
 'img/serra.svg');

-- Avaliações de exemplo (os depoimentos que já estavam no site). Apague pelo painel quando tiver avaliações reais.
INSERT INTO avaliacoes (excursao_id, nome, nota, comentario) VALUES
(1, 'Mariana S.', 5, 'A viagem para a Ilha do Mel foi tranquila do início ao fim.'),
(2, 'Roberto A.', 5, 'Já fiz três excursões e sempre foi bem organizado.'),
(3, 'Fernanda L.', 4, 'Gostei de poder ver todas as datas no site antes de decidir.');

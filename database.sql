-- Humiq — DDL basis data db_chatbot_nlp
CREATE DATABASE IF NOT EXISTS db_chatbot_nlp
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_chatbot_nlp;

CREATE TABLE IF NOT EXISTS tb_intents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_kode VARCHAR(50) NOT NULL UNIQUE,
  nama_topik VARCHAR(120) NOT NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_patterns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NOT NULL,
  pola_mentah TEXT NOT NULL,
  pola_bersih TEXT NOT NULL,
  CONSTRAINT fk_pattern_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_responses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NOT NULL,
  teks_jawaban TEXT NOT NULL,
  CONSTRAINT fk_response_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tb_chat_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  intent_id INT NULL,
  pesan_user TEXT NOT NULL,
  tokens_bersih TEXT NOT NULL,
  confidence_score DECIMAL(5,4) NOT NULL DEFAULT 0,
  sentiment_label ENUM('Positif','Netral','Negatif') NOT NULL,
  sentiment_score DECIMAL(6,2) NOT NULL DEFAULT 0,
  is_fallback TINYINT(1) NOT NULL DEFAULT 0,
  waktu_chat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_intent FOREIGN KEY (intent_id)
    REFERENCES tb_intents(id) ON DELETE SET NULL,
  INDEX idx_waktu_chat (waktu_chat),
  INDEX idx_sentiment_label (sentiment_label),
  INDEX idx_is_fallback (is_fallback)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

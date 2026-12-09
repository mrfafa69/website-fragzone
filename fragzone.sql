-- ========================================================
-- BASE DE DADOS: FragZone (Projeto PAP - Versão Completa)
-- Aluno: Fábio Reis de Almeida | Turma: 31S3
-- ========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

CREATE DATABASE IF NOT EXISTS `fragzone` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fragzone`;

-- 1. UTILIZADORES
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` varchar(30) NOT NULL,
  `email` varchar(190) NOT NULL,
  `steam_id` varchar(40) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('player','organizer','admin') NOT NULL DEFAULT 'player',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. EQUIPAS
CREATE TABLE IF NOT EXISTS `teams` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `tag` varchar(8) NOT NULL,
  `description` varchar(500) DEFAULT NULL,
  `captain_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `fk_teams_captain` (`captain_id`),
  CONSTRAINT `fk_teams_captain` FOREIGN KEY (`captain_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. MEMBROS DAS EQUIPAS
CREATE TABLE IF NOT EXISTS `team_members` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `member_role` enum('Capitão','Titular','Suplente') NOT NULL DEFAULT 'Titular',
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_team_user` (`team_id`, `user_id`),
  KEY `fk_tm_user` (`user_id`),
  CONSTRAINT `fk_tm_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. TORNEIOS
CREATE TABLE IF NOT EXISTS `tournaments` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `game` varchar(40) NOT NULL DEFAULT 'CS2',
  `format` enum('Individual 1v1','Equipas 5v5') NOT NULL DEFAULT 'Equipas 5v5',
  `prize` varchar(80) NOT NULL DEFAULT 'Troféu Digital + Destaque',
  `max_participants` smallint(5) UNSIGNED NOT NULL DEFAULT 8,
  `start_date` date NOT NULL,
  `status` enum('Inscrições Abertas','Em Curso','Concluído') NOT NULL DEFAULT 'Inscrições Abertas',
  `entry_fee` varchar(30) NOT NULL DEFAULT 'Gratuito',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_tourn_creator` (`created_by`),
  CONSTRAINT `fk_tourn_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. INSCRIÇÕES EM TORNEIOS (Individual ou Equipa)
CREATE TABLE IF NOT EXISTS `tournament_registrations` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `team_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('Confirmada','Pendente','Cancelada') NOT NULL DEFAULT 'Confirmada',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_reg_tourn` (`tournament_id`),
  KEY `fk_reg_user` (`user_id`),
  KEY `fk_reg_team` (`team_id`),
  CONSTRAINT `fk_reg_tourn` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reg_team` FOREIGN KEY (`team_id`) REFERENCES `teams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CONFRONTOS / PARTIDAS E QUADRO DE ELIMINATÓRIAS
CREATE TABLE IF NOT EXISTS `matches` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tournament_id` int(10) UNSIGNED NOT NULL,
  `round_number` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `round_name` varchar(50) NOT NULL DEFAULT 'Quartos de Final',
  `match_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `participant1_name` varchar(80) DEFAULT 'A definir',
  `participant2_name` varchar(80) DEFAULT 'A definir',
  `score1` tinyint(3) UNSIGNED DEFAULT NULL,
  `score2` tinyint(3) UNSIGNED DEFAULT NULL,
  `winner_name` varchar(80) DEFAULT NULL,
  `status` enum('Agendado','Aguardando Validação','Validado') NOT NULL DEFAULT 'Agendado',
  `validated_by` int(10) UNSIGNED DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_match_tourn` (`tournament_id`),
  KEY `fk_match_val` (`validated_by`),
  CONSTRAINT `fk_match_tourn` FOREIGN KEY (`tournament_id`) REFERENCES `tournaments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_match_val` FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- DADOS DE DEMONSTRAÇÃO (Password para todas as contas: 123456)
-- ========================================================
INSERT INTO `users` (`id`, `username`, `email`, `steam_id`, `password_hash`, `role`) VALUES
(1, 'admin_frag', 'admin@fragzone.pt', 'STEAM_0:1:100001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'org_fabio', 'fabio@fragzone.pt', 'STEAM_0:0:100002', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'organizer'),
(3, 's1mple', 's1mple@fragzone.pt', 'STEAM_0:1:36968273', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player'),
(4, 'ZywOo', 'zywoo@fragzone.pt', 'STEAM_0:0:76700232', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player'),
(5, 'karrigan', 'karrigan@fragzone.pt', 'STEAM_0:1:22113344', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player'),
(6, 'NiKo', 'niko@fragzone.pt', 'STEAM_0:0:55667788', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'player');

INSERT INTO `teams` (`id`, `name`, `tag`, `description`, `captain_id`) VALUES
(1, 'Natus Vincere', 'NAVI', 'Equipa competitiva focada em torneios táticos 5v5.', 3),
(2, 'Team Vitality', 'VIT', 'Formação internacional de Counter-Strike 2.', 4),
(3, 'FaZe Clan', 'FAZE', 'Equipa agressiva especialista em mapas Active Duty.', 5),
(4, 'G2 Esports', 'G2', 'Equipa europeia de alto rendimento em CS2.', 6);

INSERT INTO `team_members` (`team_id`, `user_id`, `member_role`) VALUES
(1, 3, 'Capitão'),
(2, 4, 'Capitão'),
(3, 5, 'Capitão'),
(4, 6, 'Capitão');

INSERT INTO `tournaments` (`id`, `name`, `description`, `game`, `format`, `prize`, `max_participants`, `start_date`, `status`, `entry_fee`, `created_by`) VALUES
(1, 'FragZone CS2 Pro Cup 2026', 'Torneio eliminatório oficial 5v5 em mapas Active Duty (Mirage, Inferno, Nuke).', 'CS2', 'Equipas 5v5', 'Troféu PAP + Destaque Hall of Fame', 4, '2026-12-10', 'Em Curso', 'Gratuito', 1),
(2, 'FragZone CS2 1v1 Aim Arena', 'Competição individual rápida em mapa aim_map (MR12).', 'CS2', 'Individual 1v1', 'Medalha Digital 1v1 King', 16, '2026-12-18', 'Inscrições Abertas', 'Gratuito', 2),
(3, 'Winter Masters League 5v5', 'Torneio de inverno para equipas da comunidade escolar e amadora.', 'CS2', 'Equipas 5v5', 'Certificado Campeão Inverno', 8, '2027-01-15', 'Inscrições Abertas', 'Gratuito', 1);

INSERT INTO `tournament_registrations` (`tournament_id`, `user_id`, `team_id`, `status`) VALUES
(1, NULL, 1, 'Confirmada'),
(1, NULL, 2, 'Confirmada'),
(1, NULL, 3, 'Confirmada'),
(1, NULL, 4, 'Confirmada'),
(2, 3, NULL, 'Confirmada'),
(2, 4, NULL, 'Confirmada');

INSERT INTO `matches` (`id`, `tournament_id`, `round_number`, `round_name`, `match_order`, `participant1_name`, `participant2_name`, `score1`, `score2`, `winner_name`, `status`, `validated_by`) VALUES
(1, 1, 1, 'Meias-Finais', 1, '[NAVI] Natus Vincere', '[FAZE] FaZe Clan', 13, 9, '[NAVI] Natus Vincere', 'Validado', 1),
(2, 1, 1, 'Meias-Finais', 2, '[VIT] Team Vitality', '[G2] G2 Esports', 11, 13, '[G2] G2 Esports', 'Aguardando Validação', NULL),
(3, 1, 2, 'Grande Final', 1, '[NAVI] Natus Vincere', 'A definir', NULL, NULL, NULL, 'Agendado', NULL);

COMMIT;

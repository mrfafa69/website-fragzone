FRAGZONE - Plataforma Online de Organização e Gestão de Torneios de Counter-Strike 2
=====================================================================================
Autor: Fábio Reis de Almeida (31S3) - Escola Secundária de Gago Coutinho (PAP 2026/27)

COMO INSTALAR NO XAMPP:
1. Copia a pasta 'fragzone' para C:\xampp\htdocs\
2. Inicia Apache e MySQL no XAMPP Control Panel.
3. Abre http://localhost/phpmyadmin e importa o ficheiro 'database/fragzone.sql'.
4. Acede a http://localhost/fragzone/ no navegador.

CONTAS DE TESTE INCLUÍDAS NA BASE DE DADOS (Password para todas: 123456):
- Administrador: admin_frag
- Organizador:   org_fabio
- Jogadores:     s1mple | ZywOo | karrigan | NiKo

FUNCIONALIDADES IMPLEMENTADAS DE ACORDO COM A PROPOSTA DA PAP:
- Base de dados relacional completa (users, teams, team_members, tournaments, tournament_registrations, matches).
- Registo, login, sessões seguras (session_regenerate_id), proteção CSRF e controlo de cargos (player, organizer, admin).
- Gestão de equipas 5v5 (criação de equipa, associação de jogadores e lineup).
- Listagem, filtros e detalhe de torneios (1v1 e 5v5) com inscrição gratuita.
- Quadro de eliminatórias (bracket) por rondas, submissão de resultados pelos jogadores e validação oficial pela administração com avanço automático do vencedor.
- Design responsivo para computador e telemóvel.

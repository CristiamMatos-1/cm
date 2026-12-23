# ITSM Pro — Plataforma Modular (PHP 8 / MySQL)

Sistema de gestão empresarial modular construído em **PHP 8+ (PDO)** e **MySQL / MariaDB**, compatível com hospedagem compartilhada **cPanel**, reunindo Helpdesk/ITSM, **Projetos de Marketing Digital**, **Assistência Técnica (OS)**, **Pagamentos Pix Banco C6 (OAuth2 + mTLS)** e **Agente Autônomo de Notificações e Cobranças**.

---

## 1. Arquitetura Modular de Pastas

```text
/
├── .env.example                       # Template de credenciais (copiar para .env fora do Git)
├── .htaccess                          # Hardening Apache (bloqueia .env, certs, logs, /modules, /config, /storage, /cron)
├── composer.json                      # Dependências: PHPMailer, Dompdf e vlucas/phpdotenv
├── index.php                          # Front Controller (headers HTTP + rotas legadas + rotas /m/<modulo>)
├── config/
│   ├── Bootstrap.php                  # Autoload PSR-4, .env, timezone, sessão segura e error_log
│   ├── Env.php                        # Loader seguro de .env (usa phpdotenv ou fallback nativo)
│   ├── Database.php                   # Singleton PDO (utf8mb4, prepared statements nativos, transações)
│   ├── AuthMiddleware.php             # Controle de Acesso RBAC (admin, tecnico, cliente + permissões)
│   ├── ModuleRegistry.php             # Roteamento modular e menu lateral dinâmico por perfil
│   ├── ModuleController.php           # Controller base dos módulos (CSRF, JSON AJAX, views)
│   └── StorageGuard.php               # Upload validado (MIME real + renomeação) e download autenticado
├── app/                               # Núcleo ITSM legado (100% preservado e endurecido)
├── modules/
│   ├── marketing/                     # Propostas, aprovação auditada (IP/UA) e timeline AJAX
│   ├── assistencia-tecnica/           # OS Notebooks/Desktops, fotos seguras, orçamento e Relatório PDF
│   ├── financeiro-c6/                 # OAuth2 + mTLS Banco C6, QR Code Pix, Copia e Cola e recorrência
│   └── agente-notificacoes/           # Varredura de pendências, PHPMailer SMTP, WhatsApp Webhook e cooldown
├── api/
│   └── webhooks/
│       └── c6.php                     # Endpoint dedicado para Webhook do Banco C6 (baixa automática)
├── cron/
│   └── agente_pendencias.php          # Script CLI-only (ou X-Cron-Token) para Cron Job do cPanel
├── storage/                           # Bloqueado pela web (.htaccess)
│   ├── certs/                         # Certificados mTLS do Banco C6 (.crt e .key)
│   ├── logs/                          # Logs isolados (php_error.log, cron_agente.log)
│   └── uploads/                       # Uploads privados (marketing/, assistencia/)
└── database/
    ├── migracao_correcao_schema.sql   # Migração v2 (preservada)
    └── migracao_v3_modulos.sql        # Migração v3 idempotente (correções + 4 módulos)
```

---

## 2. Segurança Implementada

- **Banco de Dados:** Exclusivamente **PDO** com `PDO::ATTR_EMULATE_PREPARES => false`, *prepared statements* e transações (`beginTransaction`/`commit`/`rollBack` + `SELECT ... FOR UPDATE`) nas operações financeiras, aprovação de propostas/orçamentos e baixa de pagamentos.
- **Autenticação e Senhas:** `password_hash` / `password_verify` com **Argon2id** (fallback automático para Bcrypt cost 12) e rehash transparente no login, `session_regenerate_id(true)`, rotação de token CSRF, rate limiting de tentativas de login e logout via `POST` com CSRF.
- **RBAC Estrito:** Separação clara entre `admin`, `tecnico` (com permissões granulares) e `cliente` (com verificação de ownership `cliente_id` em projetos, OS, faturas e arquivos privados).
- **Proteção contra XSS / CSRF / Header Injection:** Sanitização de saídas via `Security::esc()` (`ENT_QUOTES | ENT_HTML5`), `Security::jsonForScript()`, validação CSRF com `hash_equals` em todos os formulários POST e requisições AJAX, sanitização de cabeçalhos de e-mail e uso de `APP_URL` no `.env` (evitando Host Header Injection).
- **Proteção de Arquivos e Uploads:** `.htaccess` bloqueia acesso web direto a `.env`, `.git`, `.crt`, `.key`, `.zip`, `.sql`, `.log`, `/app`, `/config`, `/modules`, `/storage`, `/cron`, `/database` e `/vendor`. Uploads privados validam `is_uploaded_file`, extensão, MIME real (`finfo_file`), integridade de imagem (`getimagesize`) e renomeação criptográfica.

---

## 3. Dependências (`composer.json`)

Instale as dependências no servidor (ou gere `vendor/` localmente antes de publicar):

```bash
composer install --no-dev --optimize-autoloader
```

Pacotes utilizados:
- `phpmailer/phpmailer` (`^7.0`) — envio de e-mails HTML responsivos com SMTP autenticado e anexo PDF.
- `dompdf/dompdf` (`^3.1`) — geração de PDF do Relatório Técnico Final de Assistência Técnica (possui fallback automático para visualização HTML pronta para impressão caso `vendor/` ainda não tenha sido instalado).
- `vlucas/phpdotenv` (`^5.6`) — leitura de `.env` (com loader nativo integrado em `config/Env.php` como fallback zero-dependência).

---

## 4. Variáveis de Ambiente (`.env`)

Copie `.env.example` para `.env` na raiz da aplicação (ex.: `/home2/coninfom/public_html/cm/.env`) e ajuste as credenciais reais. **Nunca versione o `.env` no Git.**

| Grupo | Variáveis | Descrição |
| :--- | :--- | :--- |
| **Aplicação** | `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `BASE_URL`, `APP_TIMEZONE` | URL pública (`https://devsolutio.com.br/cm`), subdiretório (`/cm`) e debug (`0` em produção). |
| **MySQL (PDO)** | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Credenciais do banco MySQL criado no cPanel. |
| **SMTP (PHPMailer)** | `SMTP_ENABLED`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` | Servidor SMTP autenticado (ex.: porta `465` com `smtps` ou `587` com `tls`). |
| **Banco C6 (mTLS)** | `C6_ENV`, `C6_API_BASE_URL`, `C6_TOKEN_URL`, `C6_CLIENT_ID`, `C6_CLIENT_SECRET`, `C6_PIX_KEY`, `C6_CERT_PATH`, `C6_KEY_PATH`, `C6_KEY_PASSPHRASE`, `C6_WEBHOOK_SECRET` | Credenciais OAuth2, chave Pix e caminhos dos certificados `.crt`/`.key` em `storage/certs/`. |
| **Agente / Cron** | `CRON_SECRET_TOKEN`, `NOTIF_COOLDOWN_HOURS`, `NOTIF_INVOICE_DAYS_BEFORE` | Token de segurança, janela anti-spam (padrão `24`h) e antecedência de aviso de vencimento (`3` dias). |
| **WhatsApp Webhook** | `WHATSAPP_WEBHOOK_ENABLED`, `WHATSAPP_WEBHOOK_URL`, `WHATSAPP_WEBHOOK_TOKEN` | Opcional: ativa envio multicanal para API/webhook externo de WhatsApp. |
| **IA (Opcional)** | `GEMINI_API_KEY` | Chave Google Gemini para triagem técnica de chamados. |

> **Certificados Banco C6:** Envie `c6_client.crt` e `c6_client.key` via Gerenciador de Arquivos/SFTP do cPanel para `storage/certs/` com permissão `0600`. Essa pasta é protegida contra acesso HTTP pelo `.htaccess`.

---

## 5. Atualização do Banco de Dados (MySQL / cPanel)

| Cenário | Arquivo SQL | Como aplicar |
| :--- | :--- | :--- |
| **Banco já em produção (Recomendado)** | `database/migracao_v3_modulos.sql` | 1. Faça **Backup** no phpMyAdmin (`Exportar > Rápido > SQL`).<br>2. Selecione o banco do sistema.<br>3. Aba **Importar** > envie `database/migracao_v3_modulos.sql`. |
| **Instalação do zero** | `database.sql` + `database/migracao_v3_modulos.sql` | Importe primeiro `database.sql` e em seguida `database/migracao_v3_modulos.sql`. |

O script `database/migracao_v3_modulos.sql` é **100% idempotente** (não apaga nem sobrescreve dados existentes). Ele corrige colunas ausentes em tabelas legadas (`contracts.status`, `companies.telefone/email_contato/endereco_completo`, `financeiro_contabil.status`) e cria todas as tabelas dos 4 módulos com chaves estrangeiras, índices e `created_at`/`updated_at`.

---

## 6. Rotas dos Novos Módulos e Webhook

- **Marketing Digital:** `/m/marketing` (admin e cliente) · Aprovação pública: `/m/marketing/proposta/{token}`
- **Assistência Técnica (OS):** `/m/assistencia-tecnica` (admin, técnico e cliente) · Aprovação pública: `/m/assistencia-tecnica/aprovar/{token}` · Relatório HTML/PDF: `/m/assistencia-tecnica/relatorio/{id}` e `/m/assistencia-tecnica/relatorioPdf/{id}`
- **Pagamentos Banco C6:** `/m/financeiro-c6` (admin, técnico financeiro e cliente) · Tela Pix QR Code: `/m/financeiro-c6/pagar/{id}`
- **Webhook Banco C6:** `POST https://devsolutio.com.br/cm/api/webhooks/c6.php` (configure `X-Webhook-Token` ou assinatura HMAC `X-C6-Signature` com o valor de `C6_WEBHOOK_SECRET`)
- **Agente de Notificações:** `/m/agente-notificacoes` (somente admin)

---

## 7. Configuração do Cron Job no cPanel / Servidor Linux

No **cPanel > Trabalhos Cron (Cron Jobs)**, cadastre a execução horária (ou a cada 30 minutos) do script CLI:

- **Agendamento (a cada 1 hora):** `0 * * * *`
- **Comando exato (ajuste o caminho se o usuário cPanel for diferente):**

```bash
/usr/local/bin/php /home2/coninfom/public_html/cm/cron/agente_pendencias.php >> /home2/coninfom/public_html/cm/storage/logs/cron_agente.log 2>&1
```

*(Caso o seu servidor cPanel utilize o diretório `/home/devsolutiocom/public_html/cm`, substitua `/home2/coninfom` pelo caminho da sua conta no cPanel.)*

---

## 8. Deploy Seguro (cPanel Git e GitHub Actions)

Tanto `.cpanel.yml` quanto `.github/workflows/deploy-cpanel-sftp.yml` foram atualizados para **preservar** `.env`, `uploads/`, `storage/certs/`, `storage/logs/`, `storage/uploads/` e `vendor/` no servidor remoto durante cada deploy.

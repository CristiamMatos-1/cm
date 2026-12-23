# ITSM Pro — Plataforma Modular (PHP 8.2 / MySQL)

Sistema de gestão empresarial modular construído em **PHP 8.2+ (PDO)** e **MySQL / MariaDB**, compatível com hospedagem compartilhada **cPanel**, reunindo Helpdesk/ITSM, **Projetos de Marketing Digital**, **Assistência Técnica (OS)**, **Pagamentos Mercado Pago (Checkout Transparente)** e **Agente Autônomo de Notificações e Cobranças**.

---

## 1. Arquitetura Modular de Pastas

```text
/
├── .env.example                       # Template de credenciais (copiar para .env fora do Git)
├── .htaccess                          # Hardening Apache (bloqueia .env, logs, /modules, /config, /storage, /cron)
├── composer.json                      # Dependências: Mercado Pago SDK v3, PHPMailer, Dompdf e phpdotenv
├── index.php                          # Front Controller (headers HTTP + CSP + rotas legadas + /m/<modulo>)
├── config/
│   ├── Bootstrap.php                  # Autoload PSR-4, .env, timezone, sessão segura e error_log
│   ├── Env.php                        # Loader seguro de .env (usa phpdotenv ou fallback nativo)
│   ├── Database.php                   # Singleton PDO (utf8mb4, prepared statements nativos, transações)
│   ├── AuthMiddleware.php             # RBAC estrito (superadmin, admin, engenheiro, tecnico, cliente)
│   ├── ModuleRegistry.php             # Roteamento modular e menu lateral dinâmico por perfil
│   ├── ModuleController.php           # Controller base dos módulos (CSRF, JSON AJAX, views)
│   ├── SchemaMigrator.php             # Migração automática idempotente v4 (sem perda de dados)
│   └── StorageGuard.php               # Upload validado (MIME real + renomeação) e download autenticado
├── app/                               # Núcleo ITSM legado (100% preservado e endurecido)
├── modules/
│   ├── marketing/                     # Propostas, valores DevSolutio vs Plataformas, aprovação e timeline AJAX
│   ├── assistencia-tecnica/           # OS Notebooks/Desktops, fotos seguras, orçamento e Relatório PDF
│   ├── pagamentos/                    # Mercado Pago SDK v3, Checkout Transparente (Pix, Cartão, Transferência), painel Superadmin
│   └── agente-notificacoes/           # Varredura de pendências, PHPMailer SMTP, WhatsApp Webhook e cooldown
├── api/
│   └── webhooks/
│       └── mercadopago.php            # Endpoint oficial /api/webhooks/mercadopago (validação HMAC x-signature)
├── cron/
│   └── agente_pendencias.php          # Script CLI-only (ou X-Cron-Token) para Cron Job do cPanel
├── storage/                           # Bloqueado pela web (.htaccess)
│   ├── logs/                          # Logs isolados (php_error.log, cron_agente.log)
│   └── uploads/                       # Uploads privados (marketing/, assistencia/)
└── database/
    ├── migracao_correcao_schema.sql   # Migração v2 (preservada)
    ├── migracao_v3_modulos.sql        # Migração v3 idempotente (Marketing, OS e Agente)
    └── migracao_v4_mercadopago.sql    # Migração v4 idempotente (Mercado Pago, Superadmin e histórico)
```

---

## 2. Segurança Implementada

- **Banco de Dados:** Exclusivamente **PDO** com `PDO::ATTR_EMULATE_PREPARES => false`, *prepared statements* e transações (`beginTransaction`/`commit`/`rollBack` + `SELECT ... FOR UPDATE`) nas operações financeiras, aprovação de propostas/orçamentos e baixa de pagamentos.
- **Autenticação e Senhas:** `password_hash` / `password_verify` com **Argon2id** (fallback automático para Bcrypt cost 12) e rehash transparente no login, `session_regenerate_id(true)`, rotação de token CSRF, rate limiting de tentativas de login e logout via `POST` com CSRF.
- **RBAC Estrito (`superadmin`):** Separação entre `superadmin`, `admin`, `engenheiro`, `tecnico` (com permissões granulares) e `cliente` (com verificação de ownership `cliente_id`). As rotas de configuração, credenciais, teste de API e auditoria do Mercado Pago exigem **estritamente `role === 'superadmin'`** no backend (`AuthMiddleware::requireSuperAdmin()`) e ficam ocultas no frontend para todos os demais perfis (incluindo `admin` padrão).
- **Credenciais Criptografadas:** `Access Token` e `Webhook Secret` do Mercado Pago são cifrados em **AES-256-GCM** (`APP_ENCRYPTION_KEY`) antes de gravados em `mp_configuracoes`, nunca retornam em texto puro para o frontend (apenas mascarados como `APP_USR-****1234`) e toda alteração gera registro em `mp_config_auditoria`.
- **Checkout Transparente & Webhook Mercado Pago:** Tokenização PCI de cartões 100% no navegador via SDK JS v2 / Payment Brick, cabeçalho `X-Idempotency-Key` (UUID v4) obrigatório em toda criação de pagamento e validação criptográfica HMAC-SHA256 do cabeçalho `x-signature` no Webhook antes de consultar `/v1/payments/{id}` e atualizar pedidos.
- **Proteção contra XSS / CSRF / Uploads:** Sanitização de saídas via `Security::esc()`, `Content-Security-Policy` restritivo liberando apenas os domínios oficiais do Mercado Pago, validação CSRF via `hash_equals` e bloqueio de arquivos/pastas internas no `.htaccess`.

---

## 3. Dependências (`composer.json` — PHP >= 8.2)

```bash
composer install --no-dev --optimize-autoloader
```

Pacotes utilizados:
- `mercadopago/dx-php` (`^3.0`) — SDK oficial do Mercado Pago para PHP (API `/v1/payments`, `/v1/payment_methods`, `/checkout/preferences`).
- `phpmailer/phpmailer` (`^7.0`) — envio de e-mails HTML responsivos com SMTP autenticado e anexo PDF.
- `dompdf/dompdf` (`^3.1`) — geração de PDF do Relatório Técnico Final de Assistência Técnica.
- `vlucas/phpdotenv` (`^5.6`) — leitura de `.env` (com fallback nativo em `config/Env.php`).

---

## 4. Variáveis de Ambiente (`.env`)

Copie `.env.example` para `.env` na raiz da aplicação (ex.: `/home2/devsolutiocom/public_html/cm/.env`) e ajuste as credenciais reais. **Nunca versione o `.env` no Git.**

| Grupo | Variáveis | Descrição |
| :--- | :--- | :--- |
| **Aplicação** | `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `BASE_URL`, `APP_TIMEZONE` | URL pública (`https://devsolutio.com.br/cm`), subdiretório (`/cm`) e debug (`0` em produção). |
| **MySQL (PDO)** | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Credenciais do banco MySQL criado no cPanel. |
| **Criptografia** | `APP_ENCRYPTION_KEY` | Chave AES-256-GCM para criptografar `Access Token` e `Webhook Secret` do Mercado Pago no banco (`php -r "echo 'base64:' . base64_encode(random_bytes(32));"`). |
| **SMTP (PHPMailer)** | `SMTP_ENABLED`, `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` | Servidor SMTP autenticado (ex.: porta `465` com `smtps` ou `587` com `tls`). |
| **Agente / Cron** | `CRON_SECRET_TOKEN`, `NOTIF_COOLDOWN_HOURS`, `NOTIF_INVOICE_DAYS_BEFORE` | Token de segurança, janela anti-spam (padrão `24`h) e antecedência de aviso de vencimento (`3` dias). |
| **WhatsApp Webhook** | `WHATSAPP_WEBHOOK_ENABLED`, `WHATSAPP_WEBHOOK_URL`, `WHATSAPP_WEBHOOK_TOKEN` | Opcional: ativa envio multicanal para API/webhook externo de WhatsApp. |
| **IA (Opcional)** | `GEMINI_API_KEY` | Chave Google Gemini para triagem técnica de chamados. |

> **Credenciais do Mercado Pago:** São gerenciadas exclusivamente pelo **Superadministrador** em `/m/pagamentos/configuracoes` (Ambiente Sandbox/Produção, Public Key, Access Token, Webhook Secret e toggles de Pix, Cartão de Crédito e Transferência).

---

## 5. Atualização do Banco de Dados (MySQL / cPanel)

O `SchemaMigrator` aplica automaticamente a migração **v4** de forma segura e idempotente na primeira requisição autenticada (incluindo promoção automática do administrador principal a `superadmin` caso ainda não exista nenhum, e migração preservada de histórico legado). Caso prefira aplicar manualmente no phpMyAdmin:

| Cenário | Arquivo SQL | Como aplicar |
| :--- | :--- | :--- |
| **Banco já em produção (Recomendado)** | `database/migracao_v4_mercadopago.sql` | Faça backup no phpMyAdmin e importe `database/migracao_v4_mercadopago.sql`. |
| **Instalação do zero** | `database.sql` → `database/migracao_v3_modulos.sql` → `database/migracao_v4_mercadopago.sql` | Importe os três arquivos nessa ordem. |

---

## 6. Rotas dos Módulos e Webhook Mercado Pago

- **Marketing Digital:** `/m/marketing` (admin/superadmin e cliente) · Aprovação pública: `/m/marketing/proposta/{token}`
- **Assistência Técnica (OS):** `/m/assistencia-tecnica` (admin/superadmin, técnico e cliente) · Aprovação pública: `/m/assistencia-tecnica/aprovar/{token}` · Relatório HTML/PDF: `/m/assistencia-tecnica/relatorio/{id}` e `/m/assistencia-tecnica/relatorioPdf/{id}`
- **Pagamentos Mercado Pago:** `/m/pagamentos` (admin/superadmin, financeiro e cliente) · Checkout Transparente: `/m/pagamentos/pagar/{id}`
- **Configuração Mercado Pago (Exclusivo Superadmin):** `/m/pagamentos/configuracoes`
- **Webhook Oficial Mercado Pago:** `POST https://devsolutio.com.br/cm/api/webhooks/mercadopago` (configure os eventos `payment.created` e `payment.updated` no painel Mercado Pago Developers e informe a Assinatura Secreta no painel do Superadmin)
- **Agente de Notificações:** `/m/agente-notificacoes` (admin/superadmin)

---

## 7. Configuração do Cron Job no cPanel / Servidor Linux

No **cPanel > Trabalhos Cron (Cron Jobs)**, cadastre a execução horária do script CLI:

- **Agendamento (a cada 1 hora):** `0 * * * *`
- **Comando:**

```bash
/usr/local/bin/php /home2/devsolutiocom/public_html/cm/cron/agente_pendencias.php >> /home2/devsolutiocom/public_html/cm/storage/logs/cron_agente.log 2>&1
```

---

## 8. Deploy Seguro (cPanel Git e GitHub Actions)

Tanto `.cpanel.yml` quanto `.github/workflows/deploy-cpanel-sftp.yml` preservam `.env`, `uploads/`, `storage/logs/` e `storage/uploads/` no servidor remoto durante cada deploy, empacotando automaticamente as dependências Composer (PHP 8.2).

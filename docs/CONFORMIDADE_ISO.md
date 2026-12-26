# Conformidade ISO/IEC/IEEE — Sistema Web DevSolutio (Nova Lima - MG)

**Versão do Documento:** 6.3  
**Data:** 2026-12-26  
**Organização:** DevSolutio Soluções em Tecnologia (Nova Lima — MG)  
**Stack Técnica:** PHP 8.2+ (MVC + Arquitetura Modular `/modules`), MySQL / MariaDB (PDO Prepared Statements), Tailwind CSS + CSS Customizado (Light/Dark Mode), Dompdf (PDF A4 Timbrado).

---

## 1. Visão Geral

Este documento mapeia de forma objetiva e verificável como o sistema web da **DevSolutio** atende às normas internacionais de Engenharia de Software, Qualidade de Produto, Medição, Requisitos e Gestão da Qualidade (**ISO/IEC 12207**, **ISO/IEC 29110**, **ISO/IEC 33000**, **ISO/IEC 25010**, **ISO/IEC 25020**, **ISO/IEC 5055**, **ISO/IEC/IEEE 29148** e **ISO 9001**), servindo como referência técnica para auditorias, manutenção evolutiva e governança de TI.

---

## 2. Ciclo de Vida e Processos

### 2.1 ISO/IEC 12207 — Processos de Ciclo de Vida de Software
| Processo ISO 12207 | Implementação no Sistema DevSolutio | Artefatos / Arquivos |
|---|---|---|
| **Aquisição & Fornecimento** | Gestão de clientes PJ/PF, propostas comerciais, orçamentos formais, contratos SLA, vendas com classificação NF-e e pesquisa de referência de preços no Mercado Livre Brasil. | `app/Models/OrcamentoModel.php`, `modules/vendas/`, `app/Services/MercadoLivrePriceService.php` |
| **Desenvolvimento** | Arquitetura modular limpa (`app/` core + `modules/` desacoplados), controle de versão Git, migrações SQL aditivas e idempotentes (`SchemaMigrator`). | `config/SchemaMigrator.php`, `database/migracao_v6_*.sql`, `.github/workflows/deploy.yml` |
| **Operação** | Painel Administrativo, Portal do Cliente (com subcontas de funcionários CNPJ), Agente de Notificações (e-mail/WhatsApp), Checkout Transparente Mercado Pago e cobrança recorrente automática com 10 dias de antecedência. | `app/Controllers/AdminController.php`, `app/Controllers/ClientController.php`, `modules/pagamentos/` |
| **Manutenção** | Módulo ITSM (chamados com histórico de eventos e vínculo a patrimônio/OS), Assistência Técnica (mão de obra detalhada + tributos Nova Lima/MG) e Estrutura de Rede & Cabeamento (As-Built / Data Book). | `app/Models/ChamadoModel.php`, `modules/assistencia_tecnica/`, `modules/estrutura_rede/` |
| **Descarte / Retirada Segura** | Uso de *soft delete* (`deleted_at`) em contas de usuários (`users.deleted_at`) e projetos de software (`projetos_software.deleted_at`), além de inativação segura (`ativo = 0`) no catálogo de produtos e mão de obra — preservando histórico fiscal e contábil sem perda de dados. | `app/Models/ProjetoModel.php::arquivarProjeto()`, `app/Models/UserModel.php`, `modules/vendas/Repositories/CatalogoRepository.php` |

### 2.2 ISO/IEC 29110 — Perfis de Ciclo de Vida para VSE / PME
O sistema adota práticas enxutas e rastreáveis adequadas ao perfil de consultoria e engenharia PME (DevSolutio):
- **Gestão de Projetos (PM):** Módulos de Engenharia de Software (`projetos_software`), Marketing Digital (`mkt_projetos`) e Cabeamento Estruturado (`rede_projetos_os`) com status claros, responsáveis, datas previstas e entregáveis.
- **Implementação de Software (SI):** Versionamento incremental documentado (`v3` → `v4` → `v5` → `v6.0` → `v6.1` → `v6.2` → `v6.3`), migrações SQL nomeadas por versão em `database/` e deploy automatizado via GitHub Actions para cPanel.

### 2.3 ISO/IEC 33000 (sucessora da ISO/IEC 15504 / SPICE) — Avaliação de Capacidade e Maturidade de Processos
- **Trilha de Auditoria Centralizada (`audit_logs`):** Implementada em `app/Services/AuditLogService.php`, registrando automaticamente `user_id`, `user_nome`, `user_perfil`, `modulo`, `acao`, `entidade_tipo`, `entidade_id`, `resumo`, `detalhes_json`, `ip_address`, `user_agent` e `created_at`.
- **Trilhas Especializadas Complementares:**
  - `ticket_historico`: linha do tempo completa de chamados ITSM.
  - `mkt_aprovacoes_log`, `os_aprovacoes_log`, `mp_config_auditoria`: evidências com IP, User-Agent e carimbo de data/hora.
  - `notificacoes_log` e `mp_webhook_logs`: histórico auditável de integrações externas.
- **Visualização para Melhoria Contínua:** Painel consolidado de auditoria disponível em **Central de Relatórios (`/admin/relatorios`)**.

---

## 3. Qualidade de Produto e Medição

### 3.1 ISO/IEC 25010 (SQuaRE) — 8 Características de Qualidade de Produto

1. **Adequação Funcional:**
   - Cobertura completa das regras de negócio da DevSolutio (ITSM, Assistência Técnica com tributos municipais/federais de Nova Lima - MG, Vendas & Catálogo Hardware NF-e, Pesquisa Mercado Livre, Financeiro com juros legais e baixa manual, Marketing Digital, Engenharia de Software e Estrutura de Rede).
2. **Eficiência de Desempenho:**
   - Índices estratégicos em chaves estrangeiras e filtros (`idx_audit_modulo_created`, `idx_os_cliente_status`, `idx_rede_map_busca`, etc.).
   - Cache de verificação de schema por sessão (`__schema_v6_3_ready`), reduzindo consultas repetitivas ao `information_schema`.
   - Timeouts curtos (2s–4s) em integrações externas (Mercado Livre, BrasilAPI/ReceitaWS, Mercado Pago) evitando travamento da requisição.
3. **Compatibilidade:**
   - Integração limpa via JSON/REST com Mercado Livre (`GET /m/vendas/pesquisarMercadoLivre`), Mercado Pago (Checkout Transparente + Webhooks), consulta CNPJ (BrasilAPI/ReceitaWS) e e-mail/WhatsApp.
   - Interface responsiva (*mobile-first* nas telas de campo de Cabeamento e compatível com desktop/tablet/mobile no Admin e Portal do Cliente).
4. **Usabilidade:**
   - Alternador global de tema **Modo Claro / Modo Escuro** (`localStorage` + `prefers-color-scheme`) sem *flash* visual (anti-FOUC) e com alto contraste verificado.
   - Feedback visual imediato (toasts, confirmações acessíveis, modais inline sem perda de formulário e busca global por CPF/CNPJ no Dashboard).
   - **Garantia de Impressão/PDF:** `@media print` e `DocumentPrintService.php` forçam Modo Claro (papel branco/timbrado oficial DevSolutio, fonte `Times New Roman` 12pt, alinhamento justificado, formato A4) mesmo quando o sistema está em Modo Escuro.
5. **Confiabilidade:**
   - Transações atômicas com `SELECT ... FOR UPDATE` em aprovações de orçamentos (`OrcamentoModel::decide()`).
   - Fallback gracioso na pesquisa do Mercado Livre (quando a API pública sofre rate-limit/WAF, oferece faixa de referência BR + link direto de busca no ML + registro manual).
   - `SchemaMigrator` 100% aditivo e resiliente (fallback automático sem FK se tabela legada divergir), protegendo integridade dos dados em produção.
6. **Segurança:**
   - **Autenticação & Senhas:** `password_hash()` (bcrypt/argon) e flag `forcar_troca_senha`.
   - **Controle de Acesso (RBAC):** `Config\AuthMiddleware` com perfis `superadmin`, `admin`, `engenheiro`, `tecnico`, `cliente` e subcontas de funcionários CNPJ (`parent_client_id`), além de `assertClientOwnership()` contra IDOR.
   - **Segregação de Dados Sensíveis:** Custos de compra e lucro líquido são ocultados no HTML, JS e JSON para qualquer perfil que não seja Administrador (`AuthMiddleware::isAdmin()`).
   - **Proteção contra SQL Injection:** Uso consistente de PDO Prepared Statements (`prepare` + `bindValue`/`execute`).
   - **Proteção contra XSS:** Escapamento via `Security::esc()` / `htmlspecialchars()` em views e `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT` em payloads JS.
   - **Proteção contra CSRF:** Validação obrigatória de `csrf_token` (`Security::validateCsrfToken()`) em todas as rotas POST mutáveis.
   - **Segredos Criptografados:** Tokens de pagamento armazenados criptografados (`access_token_enc`, `webhook_secret_enc`) e credenciais de ambiente isoladas em `.env` fora do repositório Git.
7. **Manutenibilidade:**
   - Separação clara em `app/` (Controllers, Models, Services, Helpers, Views) e `modules/` independentes (Controller, Service, Repository, Views).
   - Componentes reutilizáveis compartilhados em `app/Views/partials/` (ex.: `modal_novo_cliente.php`, `modal_pesquisa_ml.php`) e layout unificado (`header.php`, `footer.php`, `assets/css/app.css`).
8. **Portabilidade:**
   - Configuração 100% externalizada via `.env` (`Config\Env`), compatível com desenvolvimento local (PHP built-in server / MariaDB) e produção compartilhada (Apache/cPanel/MySQL) sem alteração de código-fonte.

### 3.2 ISO/IEC 25020 — Métricas e Medição de Qualidade
Implementado em `app/Services/QualityMetricsService.php` e exibido ao vivo em **Central de Relatórios (`/admin/relatorios`)**:

| Métrica | Fórmula / Fonte | Objetivo Operacional |
|---|---|---|
| **Tempo Médio de Atendimento ITSM (MTTR)** | `AVG(TIMESTAMPDIFF(MINUTE, created_at, closed_at)) / 60` em `tickets` finalizados | Monitorar cumprimento de SLA |
| **Taxa de Resolução ITSM (%)** | `(finalizados / total_chamados) * 100` | Medir eficácia do suporte técnico |
| **Taxa de Aprovação de Orçamentos (%)** | `(aprovados / (aprovados + rejeitados)) * 100` em `budgets` | Avaliar assertividade comercial/técnica |
| **Taxa de Erros de Integração (%)** | `(erros / total_eventos) * 100` em `notificacoes_log` + `mp_webhook_logs` | Confiabilidade de APIs e mensageria |
| **Conformidade Fiscal NF-e do Catálogo (%)** | `(produtos_ativos_com_ncm / produtos_ativos) * 100` em `catalogo_itens` | Prontidão para emissão de NF-e (MG) |
| **Cobertura de Requisitos ISO 29148 (%)** | `(projetos_com_requisitos / projetos_ativos) * 100` em `projetos_software` | Rastreabilidade de engenharia |
| **Volume Auditável (30 dias)** | `COUNT(*)` em `audit_logs` nos últimos 30 dias | Evidência de governança (ISO 33000) |

### 3.3 ISO/IEC 5055 — Qualidade Estrutural de Código-Fonte (Análise Estática)
A cada entrega (incluindo v6.3), o código passa por verificação automatizada cobrindo os 4 pilares da ISO/IEC 5055:
- **Segurança (Security):** Checagem de queries PDO parametrizadas, ausência de `eval`/`exec`/`shell_exec` com entrada de usuário, validação CSRF e `Security::esc()`.
- **Confiabilidade (Reliability):** Validação sintática `php -l` em 100% dos arquivos PHP, tratamento de exceções `Throwable` em serviços e integrações externas, e testes E2E HTTP/DB.
- **Eficiência de Desempenho (Performance):** Verificação de índices SQL, remoção de consultas redundantes e carregamento assíncrono de pesquisas externas.
- **Manutenibilidade (Maintainability):** Reutilização de serviços (`DocumentPrintService`, `MercadoLivrePriceService`, `AuditLogService`, `QualityMetricsService`) e padronização de nomenclatura.

---

## 4. Requisitos e Gestão da Qualidade

### 4.1 ISO/IEC/IEEE 29148 — Engenharia de Requisitos
Foram padronizados campos estruturados de especificação e critérios de aceite nos três fluxos centrais de demanda:
1. **Engenharia de Software (`projetos_software`):**
   - `requisitos_partes_interessadas` (*Stakeholder Requirements*)
   - `requisitos_sistema` (*System Requirements — RF/RNF*)
   - `criterios_aceite` (*Acceptance & Verification Criteria*)
2. **Orçamentos (`budgets`):**
   - `requisitos_escopo` (Requisitos do cliente e escopo técnico acordado)
   - `criterios_aceite` (Condições objetivas de homologação/entrega)
3. **Chamados ITSM (`tickets`):**
   - `requisitos_solicitacao` (Requisitos e restrições da solicitação)
   - `criterios_aceite` (Critérios verificáveis para encerramento do chamado)

### 4.2 ISO 9001 — Sistema de Gestão da Qualidade (SGQ)
- **Foco no Cliente e Transparência:** Portal do Cliente dedicado com acompanhamento de chamados, projetos, laudos, OS, mapas de rack, compras e faturas, sempre com impressão/PDF oficial em papel timbrado DevSolutio.
- **Informação Documentada:** Papel timbrado dinâmico gerenciado pelo administrador, geração de documentos A4 padronizados (`Times New Roman` 12pt, justificado), laudos técnicos, Data Book As-Built e logs de aprovação formal.
- **Melhoria Contínua (PDCA):** Indicadores objetivos em `/admin/relatorios` (ISO 25020) combinados à trilha de auditoria (`audit_logs`) permitem identificar gargalos de atendimento, falhas de integração e oportunidades de ajuste de precificação.

<?php
declare(strict_types=1);

namespace app\Services;

use app\Helpers\DocumentValidator;

/**
 * Consulta automática de dados cadastrais de CNPJ na Receita Federal via APIs públicas brasileiras
 * com validação de dígitos verificadores, cache local (15 min) e fallback automático entre provedores:
 * 1) BrasilAPI (brasilapi.com.br)
 * 2) CNPJ.ws Pública (publica.cnpj.ws - inclui Inscrição Estadual)
 * 3) ReceitaWS (receitaws.com.br)
 */
final class CnpjLookupService
{
    private const CACHE_TTL = 900; // 15 minutos
    private const TIMEOUT_SECONDS = 6;

    /**
     * Consulta e retorna dados normalizados de um CNPJ.
     *
     * @return array{ok:bool, status:int, message:string, data?:array<string,mixed>}
     */
    public function consultar(string $cnpjRaw): array
    {
        $digits = DocumentValidator::onlyDigits($cnpjRaw);

        if (strlen($digits) !== 14) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Informe os 14 dígitos do CNPJ.',
            ];
        }

        if (!DocumentValidator::isValidCnpj($digits)) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'CNPJ inválido. Verifique os números digitados.',
            ];
        }

        // Verifica cache local
        $cached = $this->readCache($digits);
        if ($cached !== null) {
            return [
                'ok'      => true,
                'status'  => 200,
                'message' => 'Dados carregados com sucesso.',
                'data'    => $cached,
            ];
        }

        $providers = [
            'brasilapi' => fn(string $d): ?array => $this->queryBrasilApi($d),
            'cnpjws'    => fn(string $d): ?array => $this->queryCnpjWs($d),
            'receitaws' => fn(string $d): ?array => $this->queryReceitaWs($d),
        ];

        $notFoundCount = 0;

        foreach ($providers as $name => $fn) {
            try {
                $res = $fn($digits);
                if ($res === null) {
                    continue;
                }
                if (!empty($res['_not_found'])) {
                    $notFoundCount++;
                    continue;
                }
                $res['fonte'] = $name;
                $this->writeCache($digits, $res);
                return [
                    'ok'      => true,
                    'status'  => 200,
                    'message' => 'Dados da empresa carregados automaticamente.',
                    'data'    => $res,
                ];
            } catch (\Throwable $e) {
                error_log("[CnpjLookupService::{$name}] " . $e->getMessage());
            }
        }

        if ($notFoundCount > 0) {
            return [
                'ok'      => false,
                'status'  => 404,
                'message' => 'CNPJ não encontrado na base da Receita Federal.',
            ];
        }

        return [
            'ok'      => false,
            'status'  => 503,
            'message' => 'Serviço de consulta de CNPJ temporariamente indisponível. Preencha os dados manualmente.',
        ];
    }

    private function queryBrasilApi(string $digits): ?array
    {
        $http = $this->httpGet("https://brasilapi.com.br/api/cnpj/v1/{$digits}");
        if ($http['code'] === 404) {
            return ['_not_found' => true];
        }
        if ($http['code'] !== 200 || !is_array($http['json'])) {
            return null;
        }
        $j = $http['json'];
        if (empty($j['razao_social'])) {
            return null;
        }

        $tipoLog = trim((string)($j['descricao_tipo_de_logradouro'] ?? ''));
        $log     = trim((string)($j['logradouro'] ?? ''));
        $logradouroCompleto = trim($tipoLog !== '' && !str_starts_with(strtoupper($log), strtoupper($tipoLog))
            ? $tipoLog . ' ' . $log
            : $log);

        $regime = '';
        if (!empty($j['opcao_pelo_mei'])) {
            $regime = 'MEI';
        } elseif (!empty($j['opcao_pelo_simples'])) {
            $regime = 'Simples Nacional';
        }

        $responsavel = '';
        if (!empty($j['qsa']) && is_array($j['qsa'])) {
            foreach ($j['qsa'] as $socio) {
                if (!empty($socio['nome_socio'])) {
                    $responsavel = trim((string)$socio['nome_socio']);
                    $qual = strtoupper((string)($socio['qualificacao_socio'] ?? ''));
                    if (str_contains($qual, 'ADMIN') || str_contains($qual, 'TITULAR') || str_contains($qual, 'PRESIDENT')) {
                        break;
                    }
                }
            }
        }

        $telRaw = (string)($j['ddd_telefone_1'] ?? '');
        if (trim($telRaw) === '') {
            $telRaw = (string)($j['ddd_telefone_2'] ?? '');
        }

        $matrizFilial = strtoupper((string)($j['descricao_identificador_matriz_filial'] ?? '')) === 'FILIAL'
            ? 'filial'
            : 'matriz';

        return $this->normalize([
            'cnpj'               => $digits,
            'razao_social'       => (string)($j['razao_social'] ?? ''),
            'nome_fantasia'      => (string)($j['nome_fantasia'] ?? ''),
            'responsavel_nome'   => $responsavel,
            'regime_tributario'  => $regime,
            'inscricao_estadual' => '',
            'email'              => (string)($j['email'] ?? ''),
            'telefone'           => $telRaw,
            'cep'                => (string)($j['cep'] ?? ''),
            'logradouro'         => $logradouroCompleto,
            'numero'             => (string)($j['numero'] ?? ''),
            'complemento'        => (string)($j['complemento'] ?? ''),
            'bairro'             => (string)($j['bairro'] ?? ''),
            'cidade'             => (string)($j['municipio'] ?? ''),
            'estado'             => (string)($j['uf'] ?? ''),
            'matriz_filial'      => $matrizFilial,
            'situacao_cadastral' => (string)($j['descricao_situacao_cadastral'] ?? ''),
        ]);
    }

    private function queryCnpjWs(string $digits): ?array
    {
        $http = $this->httpGet("https://publica.cnpj.ws/cnpj/{$digits}");
        if ($http['code'] === 404) {
            return ['_not_found' => true];
        }
        if ($http['code'] !== 200 || !is_array($http['json'])) {
            return null;
        }
        $j = $http['json'];
        $est = is_array($j['estabelecimento'] ?? null) ? $j['estabelecimento'] : [];
        if (empty($j['razao_social'])) {
            return null;
        }

        $tipoLog = trim((string)($est['tipo_logradouro'] ?? ''));
        $log     = trim((string)($est['logradouro'] ?? ''));
        $logradouroCompleto = trim($tipoLog !== '' && !str_starts_with(strtoupper($log), strtoupper($tipoLog))
            ? $tipoLog . ' ' . $log
            : $log);

        $simples = is_array($j['simples'] ?? null) ? $j['simples'] : [];
        $regime = '';
        if (strcasecmp((string)($simples['mei'] ?? ''), 'Sim') === 0) {
            $regime = 'MEI';
        } elseif (strcasecmp((string)($simples['simples'] ?? ''), 'Sim') === 0) {
            $regime = 'Simples Nacional';
        }

        $ie = '';
        if (!empty($est['inscricoes_estaduais']) && is_array($est['inscricoes_estaduais'])) {
            foreach ($est['inscricoes_estaduais'] as $row) {
                if (!empty($row['inscricao_estadual'])) {
                    $ie = (string)$row['inscricao_estadual'];
                    if (!empty($row['ativo'])) {
                        break;
                    }
                }
            }
        }

        $responsavel = '';
        if (!empty($j['socios']) && is_array($j['socios'])) {
            foreach ($j['socios'] as $socio) {
                if (!empty($socio['nome'])) {
                    $responsavel = trim((string)$socio['nome']);
                    $qual = strtoupper((string)($socio['qualificacao_socio']['descricao'] ?? ''));
                    if (str_contains($qual, 'ADMIN') || str_contains($qual, 'TITULAR') || str_contains($qual, 'PRESIDENT')) {
                        break;
                    }
                }
            }
        }

        $telRaw = trim((string)($est['ddd1'] ?? '') . (string)($est['telefone1'] ?? ''));
        if ($telRaw === '') {
            $telRaw = trim((string)($est['ddd2'] ?? '') . (string)($est['telefone2'] ?? ''));
        }

        $matrizFilial = strcasecmp((string)($est['tipo'] ?? ''), 'Filial') === 0 ? 'filial' : 'matriz';

        return $this->normalize([
            'cnpj'               => $digits,
            'razao_social'       => (string)($j['razao_social'] ?? ''),
            'nome_fantasia'      => (string)($est['nome_fantasia'] ?? ''),
            'responsavel_nome'   => $responsavel,
            'regime_tributario'  => $regime,
            'inscricao_estadual' => $ie,
            'email'              => (string)($est['email'] ?? ''),
            'telefone'           => $telRaw,
            'cep'                => (string)($est['cep'] ?? ''),
            'logradouro'         => $logradouroCompleto,
            'numero'             => (string)($est['numero'] ?? ''),
            'complemento'        => (string)($est['complemento'] ?? ''),
            'bairro'             => (string)($est['bairro'] ?? ''),
            'cidade'             => (string)($est['cidade']['nome'] ?? ''),
            'estado'             => (string)($est['estado']['sigla'] ?? ''),
            'matriz_filial'      => $matrizFilial,
            'situacao_cadastral' => (string)($est['situacao_cadastral'] ?? ''),
        ]);
    }

    private function queryReceitaWs(string $digits): ?array
    {
        $http = $this->httpGet("https://receitaws.com.br/v1/cnpj/{$digits}");
        if ($http['code'] === 404) {
            return ['_not_found' => true];
        }
        if ($http['code'] !== 200 || !is_array($http['json'])) {
            return null;
        }
        $j = $http['json'];
        if (($j['status'] ?? '') === 'ERROR') {
            $msg = strtolower((string)($j['message'] ?? ''));
            if (str_contains($msg, 'inválido') || str_contains($msg, 'não encontrado')) {
                return ['_not_found' => true];
            }
            return null;
        }
        if (empty($j['nome'])) {
            return null;
        }

        $regime = '';
        if (!empty($j['simei']['optante'])) {
            $regime = 'MEI';
        } elseif (!empty($j['simples']['optante'])) {
            $regime = 'Simples Nacional';
        }

        $responsavel = '';
        if (!empty($j['qsa']) && is_array($j['qsa'])) {
            foreach ($j['qsa'] as $socio) {
                if (!empty($socio['nome'])) {
                    $responsavel = trim((string)$socio['nome']);
                    $qual = strtoupper((string)($socio['qual'] ?? ''));
                    if (str_contains($qual, 'ADMIN') || str_contains($qual, 'TITULAR') || str_contains($qual, 'PRESIDENT')) {
                        break;
                    }
                }
            }
        }

        $telRaw = (string)($j['telefone'] ?? '');
        if (str_contains($telRaw, '/')) {
            $telRaw = trim(explode('/', $telRaw)[0]);
        }

        $matrizFilial = strcasecmp((string)($j['tipo'] ?? ''), 'FILIAL') === 0 ? 'filial' : 'matriz';

        return $this->normalize([
            'cnpj'               => $digits,
            'razao_social'       => (string)($j['nome'] ?? ''),
            'nome_fantasia'      => (string)($j['fantasia'] ?? ''),
            'responsavel_nome'   => $responsavel,
            'regime_tributario'  => $regime,
            'inscricao_estadual' => '',
            'email'              => (string)($j['email'] ?? ''),
            'telefone'           => $telRaw,
            'cep'                => (string)($j['cep'] ?? ''),
            'logradouro'         => (string)($j['logradouro'] ?? ''),
            'numero'             => (string)($j['numero'] ?? ''),
            'complemento'        => (string)($j['complemento'] ?? ''),
            'bairro'             => (string)($j['bairro'] ?? ''),
            'cidade'             => (string)($j['municipio'] ?? ''),
            'estado'             => (string)($j['uf'] ?? ''),
            'matriz_filial'      => $matrizFilial,
            'situacao_cadastral' => (string)($j['situacao'] ?? ''),
        ]);
    }

    private function normalize(array $raw): array
    {
        $cepDigits = DocumentValidator::onlyDigits($raw['cep'] ?? '');
        $cepFmt = strlen($cepDigits) === 8
            ? substr($cepDigits, 0, 5) . '-' . substr($cepDigits, 5, 3)
            : '';

        $telDigits = DocumentValidator::onlyDigits($raw['telefone'] ?? '');
        if (strlen($telDigits) > 11 && str_starts_with($telDigits, '55')) {
            $telDigits = substr($telDigits, 2);
        }
        $telFmt = '';
        if (strlen($telDigits) === 11) {
            $telFmt = '(' . substr($telDigits, 0, 2) . ') ' . substr($telDigits, 2, 5) . '-' . substr($telDigits, 7, 4);
        } elseif (strlen($telDigits) === 10) {
            $telFmt = '(' . substr($telDigits, 0, 2) . ') ' . substr($telDigits, 2, 4) . '-' . substr($telDigits, 6, 4);
        } elseif ($telDigits !== '') {
            $telFmt = $telDigits;
        }

        $email = strtolower(trim((string)($raw['email'] ?? '')));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = '';
        }

        $razao    = $this->cleanText($raw['razao_social'] ?? '');
        $fantasia = $this->cleanText($raw['nome_fantasia'] ?? '');

        return [
            'cnpj'               => DocumentValidator::formatCpfCnpj($raw['cnpj'] ?? ''),
            'cnpj_digits'        => DocumentValidator::onlyDigits($raw['cnpj'] ?? ''),
            'razao_social'       => $razao,
            'nome_fantasia'      => $fantasia !== '' ? $fantasia : $razao,
            'responsavel_nome'   => $this->cleanText($raw['responsavel_nome'] ?? ''),
            'regime_tributario'  => trim((string)($raw['regime_tributario'] ?? '')),
            'inscricao_estadual' => trim((string)($raw['inscricao_estadual'] ?? '')),
            'email'              => $email,
            'telefone'           => $telFmt,
            'cep'                => $cepFmt,
            'logradouro'         => $this->cleanText($raw['logradouro'] ?? ''),
            'numero'             => $this->cleanText($raw['numero'] ?? ''),
            'complemento'        => $this->cleanText($raw['complemento'] ?? ''),
            'bairro'             => $this->cleanText($raw['bairro'] ?? ''),
            'cidade'             => $this->cleanText($raw['cidade'] ?? ''),
            'estado'             => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($raw['estado'] ?? '')), 0, 2)),
            'matriz_filial'      => ($raw['matriz_filial'] ?? 'matriz') === 'filial' ? 'filial' : 'matriz',
            'situacao_cadastral' => strtoupper($this->cleanText($raw['situacao_cadastral'] ?? '')),
        ];
    }

    private function cleanText(string $val): string
    {
        $val = preg_replace('/\s+/', ' ', trim($val)) ?? '';
        if ($val === '********' || $val === '---' || strtoupper($val) === 'NULL') {
            return '';
        }
        return $val;
    }

    /**
     * @return array{code:int, json:?array}
     */
    private function httpGet(string $url): array
    {
        if (!function_exists('curl_init')) {
            $ctx = stream_context_create([
                'http' => [
                    'method'  => 'GET',
                    'timeout' => self::TIMEOUT_SECONDS,
                    'header'  => "Accept: application/json\r\nUser-Agent: DevSolutio-CRM/1.0\r\n",
                ],
            ]);
            $body = @file_get_contents($url, false, $ctx);
            $code = 0;
            if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $code = (int)$m[1];
            }
            $json = is_string($body) ? json_decode($body, true) : null;
            return ['code' => $code, 'json' => is_array($json) ? $json : null];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => self::TIMEOUT_SECONDS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'User-Agent: DevSolutio-CRM/1.0',
            ],
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = is_string($body) ? json_decode($body, true) : null;
        return ['code' => $code, 'json' => is_array($json) ? $json : null];
    }

    private function cachePath(string $digits): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . '/devsolutio_cnpj_' . sha1($digits) . '.json';
    }

    private function readCache(string $digits): ?array
    {
        $path = $this->cachePath($digits);
        if (!is_file($path)) {
            return null;
        }
        $mtime = @filemtime($path);
        if (!$mtime || (time() - $mtime) > self::CACHE_TTL) {
            @unlink($path);
            return null;
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw)) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private function writeCache(string $digits, array $data): void
    {
        @file_put_contents($this->cachePath($digits), json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}

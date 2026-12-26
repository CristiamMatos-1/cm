<?php
declare(strict_types=1);

namespace app\Services;

use Modules\Vendas\Services\HardwareCatalogService;

/**
 * Serviço de Pesquisa e Referência de Preços no Mercado Livre Brasil (MLB).
 *
 * Consulta a API pública oficial do Mercado Livre (https://api.mercadolibre.com/sites/MLB/search?q=...).
 * Quando há bloqueio de WAF/CORS/rate-limit ou indisponibilidade de rede, retorna fallback limpo com:
 *  - link direto para busca no Mercado Livre (https://lista.mercadolivre.com.br/{slug}),
 *  - faixa de referência de mercado brasileiro (menor, médio e maior preço),
 *  - data/hora da consulta e suporte a preenchimento manual + margem de lucro (%) no modal.
 */
final class MercadoLivrePriceService
{
    public const API_SEARCH_URL = 'https://api.mercadolibre.com/sites/MLB/search';
    public const WEB_SEARCH_BASE = 'https://lista.mercadolivre.com.br/';

    /**
     * Executa consulta de referência de preços no Mercado Livre para o termo informado.
     */
    public function pesquisar(string $termo, string $plataforma = ''): array
    {
        $termo = trim($termo);
        $nowSql = date('Y-m-d H:i:s');
        $nowFmt = date('d/m/Y H:i');
        $urlBuscaMl = self::buildDirectSearchUrl($termo);

        // Obtém faixa de referência BR + ficha fiscal NF-e (offline, rápido)
        $hwService = new HardwareCatalogService();
        $refLocal = $hwService->buscarMercadoHardware($termo, $plataforma, null, false);

        $fiscalSugerido = [
            'plataforma_sugerida' => $refLocal['plataforma_sugerida'] ?? 'AMBOS',
            'categoria_sugerida'  => $refLocal['categoria_sugerida'] ?? 'Periféricos / Insumos',
            'ncm'                 => $refLocal['ncm'] ?? '8473.30.99',
            'cest'                => $refLocal['cest'] ?? '',
            'cfop_interno'        => $refLocal['cfop_interno'] ?? '5102',
            'cfop_interestadual'  => $refLocal['cfop_interestadual'] ?? '6102',
            'origem_mercadoria'   => (int)($refLocal['origem_mercadoria'] ?? 2),
            'csosn_cst'           => $refLocal['csosn_cst'] ?? '102',
            'garantia_meses'      => (int)($refLocal['garantia_meses'] ?? 12),
            'justificativa'       => $refLocal['justificativa'] ?? '',
        ];

        $live = $this->consultarApiMercadoLivre($termo);

        if ($live !== null && !empty($live['anuncios'])) {
            $precos = array_map(static fn(array $a): float => (float)$a['preco'], $live['anuncios']);
            sort($precos);
            $menor = round(min($precos), 2);
            $maior = round(max($precos), 2);
            $medio = round(array_sum($precos) / count($precos), 2);

            // Escolhe como referência principal o anúncio mais próximo da média
            $principal = $live['anuncios'][0];
            $melhorDiff = abs((float)$principal['preco'] - $medio);
            foreach ($live['anuncios'] as $anuncio) {
                $diff = abs((float)$anuncio['preco'] - $medio);
                if ($diff < $melhorDiff) {
                    $melhorDiff = $diff;
                    $principal = $anuncio;
                }
            }

            return [
                'termo'                     => $termo,
                'origem_consulta'           => 'api_mercadolivre',
                'origem_label'              => 'API Pública Mercado Livre Brasil (Tempo Real)',
                'aviso_fallback'            => null,
                'url_busca_ml'              => $urlBuscaMl,
                'consultado_em'             => $nowSql,
                'consultado_em_fmt'         => $nowFmt,
                'menor_preco'               => $menor,
                'preco_medio'               => $medio,
                'maior_preco'               => $maior,
                'total_anuncios_analisados' => count($live['anuncios']),
                'anuncios'                  => array_slice($live['anuncios'], 0, 6),
                'referencia_principal'      => [
                    'titulo' => $principal['titulo'],
                    'preco'  => $principal['preco'],
                    'link'   => $principal['link'] ?: $urlBuscaMl,
                ],
                'margem_padrao_pct'         => 30.0,
                'fiscal_sugerido'           => $fiscalSugerido,
            ];
        }

        // Fallback limpo (quando a API pública retorna 403/429/timeout em servidor cloud)
        $menor = round((float)($refLocal['preco_minimo'] ?? 100.0), 2);
        $medio = round((float)($refLocal['preco_sugerido'] ?? 180.0), 2);
        $maior = round((float)($refLocal['preco_maximo'] ?? 320.0), 2);

        $httpStatus = (int)($live['http_code'] ?? 0);
        $motivo = $httpStatus === 403 || $httpStatus === 429
            ? "A API pública do Mercado Livre limitou consultas automáticas deste servidor (HTTP {$httpStatus})."
            : 'A consulta direta à API do Mercado Livre não respondeu no momento.';

        return [
            'termo'                     => $termo,
            'origem_consulta'           => 'fallback_referencia',
            'origem_label'              => 'Referência de Mercado BR + Link Direto Mercado Livre',
            'aviso_fallback'            => $motivo . ' Exibimos abaixo a faixa de referência do mercado brasileiro e o link direto para abrir os anúncios no Mercado Livre e registrar o valor exato se desejar.',
            'url_busca_ml'              => $urlBuscaMl,
            'consultado_em'             => $nowSql,
            'consultado_em_fmt'         => $nowFmt,
            'menor_preco'               => $menor,
            'preco_medio'               => $medio,
            'maior_preco'               => $maior,
            'total_anuncios_analisados' => 0,
            'anuncios'                  => [],
            'referencia_principal'      => [
                'titulo' => 'Busca direta no Mercado Livre: ' . $termo,
                'preco'  => $medio,
                'link'   => $urlBuscaMl,
            ],
            'margem_padrao_pct'         => 30.0,
            'fiscal_sugerido'           => $fiscalSugerido,
        ];
    }

    /**
     * Gera URL limpa de busca direta no Mercado Livre Brasil.
     */
    public static function buildDirectSearchUrl(string $termo): string
    {
        $clean = trim($termo);
        if ($clean === '') {
            return 'https://www.mercadolivre.com.br/';
        }
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $clean);
        $slug = strtolower((string)($ascii !== false ? $ascii : $clean));
        $slug = (string)preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if ($slug === '') {
            return self::WEB_SEARCH_BASE . rawurlencode($clean);
        }
        return self::WEB_SEARCH_BASE . $slug;
    }

    /**
     * Consulta a API pública do Mercado Livre Brasil (MLB) com timeout curto e filtragem básica.
     */
    private function consultarApiMercadoLivre(string $termo): ?array
    {
        if (!function_exists('curl_init') || $termo === '') {
            return null;
        }

        $url = self::API_SEARCH_URL . '?q=' . rawurlencode($termo) . '&limit=12&condition=new';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Accept-Language: pt-BR,pt;q=0.9',
                'User-Agent: Mozilla/5.0 (compatible; DevSolutio-PriceRef/6.3)',
            ],
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode !== 200) {
            return ['anuncios' => [], 'http_code' => $httpCode];
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded) || empty($decoded['results']) || !is_array($decoded['results'])) {
            return ['anuncios' => [], 'http_code' => $httpCode];
        }

        $brutos = [];
        foreach ($decoded['results'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $price = isset($item['price']) ? (float)$item['price'] : 0.0;
            $title = trim((string)($item['title'] ?? ''));
            $link = trim((string)($item['permalink'] ?? ''));
            if ($price <= 0.0 || $title === '') {
                continue;
            }
            $brutos[] = [
                'titulo'       => mb_substr($title, 0, 140),
                'preco'        => round($price, 2),
                'link'         => $link,
                'condicao'     => (string)($item['condition'] ?? 'new'),
                'frete_gratis' => !empty($item['shipping']['free_shipping']),
            ];
        }

        if (empty($brutos)) {
            return ['anuncios' => [], 'http_code' => $httpCode];
        }

        // Remove outliers muito discrepantes (< 20% da mediana) como capas/adesivos
        $precos = array_column($brutos, 'preco');
        sort($precos);
        $mediana = $precos[(int)floor(count($precos) / 2)];
        $filtrados = array_values(array_filter($brutos, static fn(array $a): bool => $a['preco'] >= ($mediana * 0.20)));

        return [
            'anuncios'  => !empty($filtrados) ? $filtrados : $brutos,
            'http_code' => $httpCode,
        ];
    }
}

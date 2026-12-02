<?php

/*
| Integração com a Sefin Nacional (ESPECIFICACAO §9). Valores conferidos no manual
| de contribuintes v1.2 e no Anexo I v1.01 de produção restrita (24/11/2026).
*/
return [
    // Adaptador do EmissorNfseInterface: `sefin` (real) ou `falso` (sem rede: testes e demonstração).
    'emissor' => env('NFSE_EMISSOR', 'sefin'),

    // DANFSe (D17): gerador oficial da Receita na rede interna, ou "falso" (testes).
    'danfse' => [
        'gerador' => env('DANFSE_GERADOR', 'receita'),
        'url' => env('DANFSE_URL', 'http://danfse:8080'),
        'tempo_limite_segundos' => (int) env('DANFSE_TEMPO_LIMITE', 20),
    ],

    'ambientes' => [
        'producao_restrita' => [
            'url' => env('NFSE_URL_PRODUCAO_RESTRITA', 'https://sefin.producaorestrita.nfse.gov.br/API/SefinNacional'),
            // tpAmb da DPS: 2 = homologação (produção restrita).
            'url_parametros' => env('NFSE_URL_PARAMETROS_PRODUCAO_RESTRITA', 'https://adn.producaorestrita.nfse.gov.br/parametrizacao'),
            'tp_amb' => '2',
            // Produção restrita roda o leiaute com a Reforma Tributária: finNFSe, cNBS antes
            // da descrição e, desde o pacote de 24/11/2026, indDest depois do tomador.
            'leiaute' => 'v1.01-rtc-20261124',
            'xsd' => resource_path('nfse/xsd/producao-restrita-v1.01-20261124'),
            // A13: o XSD desta versão aceita CNPJ [0-9A-Z]{14}.
            'cnpj_alfanumerico' => true,
        ],
        'producao' => [
            'url' => env('NFSE_URL_PRODUCAO', 'https://sefin.nfse.gov.br/SefinNacional'),
            'url_parametros' => env('NFSE_URL_PARAMETROS_PRODUCAO', 'https://adn.nfse.gov.br/parametrizacao'),
            'tp_amb' => '1',
            'leiaute' => 'v1.01',
            'xsd' => resource_path('nfse/xsd/producao-v1.01-20260209'),
            // A13: o XSD de produção em vigor só aceita CNPJ com dígitos. Trocar junto com o pacote novo.
            'cnpj_alfanumerico' => false,
        ],
    ],

    // Versão do leiaute (atributo `versao` da DPS).
    'versao_leiaute' => '1.01',

    // verAplic: identifica o sistema que gerou a DPS (até 20 caracteres).
    'versao_aplicativo' => env('NFSE_VERSAO_APLICATIVO', 'contabil-0.3'),

    'assinatura' => [
        // A14: os manuais publicados não fixam o algoritmo. Confirmar no primeiro envio real;
        // se a Sefin devolver E0714, trocar aqui (`sha256` ou `sha1`).
        'algoritmo' => env('NFSE_ASSINATURA_ALGORITMO', 'sha256'),
    ],

    // A emissão é síncrona; acima disso a nota fica `incerta` e é consultada pela DPS (RN4).
    'tempo_limite_segundos' => (int) env('NFSE_TEMPO_LIMITE', 30),
    'tempo_conexao_segundos' => (int) env('NFSE_TEMPO_CONEXAO', 10),

    // Folga contra relógio adiantado: dhEmi depois do processamento na Sefin é rejeitada (E0008).
    'folga_dh_emissao_segundos' => 60,

    // RN4: espera entre consultas de uma nota incerta (minutos). Depois da lista,
    // de hora em hora até completar `consulta_incerta_horas` desde o envio.
    'consulta_incerta_minutos' => [1, 2, 5, 15, 30, 60],
    'consulta_incerta_horas' => 24,

    // Nota em `processando` sem mudança há mais que isso: o job se perdeu e volta para a fila.
    'processando_parada_minutos' => 5,

    // ZIP por período (M4): teto de notas por arquivo e de dias por pedido.
    'zip_limite_notas' => 1000,
    'zip_limite_dias' => 366,

    // D15: a resposta do convênio vale por esse tempo antes de consultar de novo.
    'convenio_validade_dias' => 7,

    // Códigos de tributação nacional que exigem o grupo `obra` na DPS (regra E0370,
    // Anexo I v1.01 da produção restrita, 20/10/2026). Mudou a regra? Atualize aqui.
    'servicos_com_obra' => ['070201', '070202', '070401', '070501', '070502', '070601', '070602', '070701', '070801', '071701', '071901', '141403', '141404'],
];

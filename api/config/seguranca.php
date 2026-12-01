<?php

/*
| Verificação em duas etapas e reautenticação (ESPECIFICACAO §4.1).
*/
return [
    'proxies_confiaveis' => array_values(array_filter(array_map(trim(...), explode(',', (string) env('TRUSTED_PROXIES', ''))))),

    // Interruptor geral da verificação em duas etapas. Desligado, o login e a
    // reautenticação pedem só a senha e o escritório não é obrigado a configurar;
    // as chaves já cadastradas ficam guardadas. Produção: sempre true.
    'duas_etapas_ativa' => (bool) env('SEGURANCA_DUAS_ETAPAS', true),

    // Nome que aparece no aplicativo autenticador (Google Authenticator, 1Password...).
    'emissor_totp' => env('SEGURANCA_EMISSOR_TOTP', env('APP_NAME', 'Contabil')),

    // Passos de 30 s aceitos antes e depois do atual (relógio do celular adiantado ou atrasado).
    'janela_totp' => 1,

    // Quantos códigos de recuperação são gerados de cada vez.
    'quantidade_codigos_recuperacao' => 8,

    // Tempo para digitar o código depois de acertar a senha.
    'desafio_login_minutos' => 5,
    // Códigos errados permitidos no mesmo desafio; depois disso, volta para a senha.
    'desafio_login_tentativas' => 5,

    // Validade da reautenticação para ações sensíveis (ver senha do certificado, cancelar nota).
    'reautenticacao_minutos' => (int) env('SEGURANCA_REAUTENTICACAO_MINUTOS', 5),
];

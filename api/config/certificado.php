<?php

/*
| Certificado A1 (ESPECIFICACAO §8).
*/
return [
    // 32 bytes em base64 (`base64:...` ou só o base64). Separada do APP_KEY: vazar um não abre o outro.
    // Gerar: php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;'
    'chave_mestra' => env('CERTIFICADO_CHAVE_MESTRA'),
    // Só durante a troca da chave mestra (`certificados:recifrar`).
    'chave_mestra_anterior' => env('CERTIFICADO_CHAVE_MESTRA_ANTERIOR'),

    // Arquivo .pfx/.p12 de A1 costuma ter poucos KB.
    'tamanho_maximo_kb' => 100,

    // RN12: ver a senha ou baixar o arquivo, por pessoa.
    'limite_revelacoes_por_hora' => 10,

    // Avisos de vencimento (dias antes; 0 = no dia).
    'avisos_dias' => [30, 15, 7, 0],

    // O certificado trocado sai do bucket depois deste prazo.
    'dias_para_apagar_substituido' => 30,
];

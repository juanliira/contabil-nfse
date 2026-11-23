<?php

return [
    /*
    | Versão vigente dos Termos de Uso e da Política de Privacidade (data da última
    | revisão). Fica gravada no aceite de cada usuário: se os textos mudarem,
    | suba a data aqui e em web/src/legal/versao.ts.
    */
    'versao_termos' => env('LEGAL_VERSAO_TERMOS', '2026-11-23.1'),

    /*
    | Registros de acesso (data, hora e IP de login, falha e logout). Marco Civil da
    | Internet, art. 15: guarda mínima de 6 meses (a margem evita apagar no limite).
    | Depois disso o comando `acessos:limpar` apaga, por minimização (LGPD).
    */
    'retencao_acessos_dias' => (int) env('LEGAL_RETENCAO_ACESSOS_DIAS', 190),
];

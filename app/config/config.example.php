<?php
if (!defined('OVIX')) { http_response_code(403); exit('Accès interdit'); }
return [
  'db' => [ 'host'=>'localhost', 'name'=>'u769580361_ovix', 'user'=>'u769580361_ovix', 'pass'=>'MOT_DE_PASSE_MYSQL', 'charset'=>'utf8mb4' ],
  'anthropic' => [ 'api_key'=>'sk-ant-VOTRE_CLE', 'model'=>'claude-sonnet-4-20250514' ],
  'mail' => [ 'host'=>'smtp.hostinger.com','port'=>465,'secure'=>'ssl','user'=>'no-reply@votredomaine.com','pass'=>'MDP_EMAIL','from_name'=>'Ovix' ],
  // 'public' = clé publique (non sensible). 'secret' = clé SECRÈTE à coller vous-même ici, sur le serveur uniquement.
  // Pour tester : commencez en sandbox (clé sk_sandbox_… + base sandbox), puis passez en live.
  'fedapay' => [
    'public' => 'pk_live_CQJIhLgHlIeqcni-qcYYuCep',
    'secret' => 'sk_live_VOTRE_CLE_SECRETE',          // ← collez ici votre clé secrète FedaPay
    'base'   => 'https://api.fedapay.com/v1',          // sandbox : https://sandbox-api.fedapay.com/v1
    'sandbox'=> false,                                  // true pendant les tests sandbox
  ],
  'app' => [ 'url'=>'https://ovix.asoras.net', 'token_ttl'=>720, 'trial_days'=>14, 'sub_price'=>5000, 'allowed_origin'=>'*', 'debug'=>false ],
];

<?php

return [

    'mode' => env('GEPG_MODE', 'live'), // live | mock
    'base_url' => env('GEPG_BASE_URL', env('GePGURL', 'https://gepg.tanzania.go.tz')),
    'client_id' => env('GEPG_CLIENT_ID', env('SpSysId', '')),
    'api_key' => env('GEPG_API_KEY', env('SpCode', '')),
    'callback_url' => env('GEPG_CALLBACK_URL', env('APP_URL') . '/api/v1/payments/callback'),
    'currency' => env('GEPG_CURRENCY', 'TZS'),

    'auth' => [
        // none | basic | bearer | header
        'type' => env('GEPG_AUTH_TYPE', 'none'),
        'username' => env('GEPG_AUTH_USER', ''),
        'password' => env('GEPG_AUTH_PASS', ''),
        'token' => env('GEPG_AUTH_TOKEN', ''),
        'header' => env('GEPG_AUTH_HEADER', 'Authorization'),
    ],

    // Legacy GePG settings (from existing system)
    'sp_sys_id' => env('SpSysId', ''),
    'sp_code' => env('SpCode', ''),
    'sp_grp_code' => env('SpGrpCode', ''),
    'coll_sp' => env('CollSp', ''),
    'sub_sp_code' => env('SubSpCode', ''),
    'coll_cent_code' => env('CollCentCode', ''),
    'gepg_code' => env('GepgCode', ''),
    'gepg_com' => env('GepgCom', ''),
    'gepg_alg' => env('GepgAlg', ''),
    'cert_pass' => env('CertPass', ''),
    'hash_alg' => env('hashALG', 'RSA-SHA256'),
    'bill_gen_by' => env('BillGenBy', ''),
    'bill_pay_opt' => env('BillPayOpt', ''),
    'pay_plan' => env('PayPlan', ''),
    'gfs_code' => env('GfsCode', ''),
    'cust_tin' => env('GEPG_CUST_TIN', ''),
    'cust_cell_num' => env('GEPG_CUST_CELL_NUM', '255739309394'),
    'bill_expiry_hours' => (int) env('BillExpiryHours', 24),
    'private_key_file' => env('privateKeyFile', ''),
    'public_key_file' => env('publicKeyFile', ''),
    'queue_name_cnr' => env('queueName_CNR', ''),
    'queue_uri' => env('QueueURI', ''),

    /*
    | Control number request endpoint (relative to base_url).
    | GePG API paths – adjust per official GePG documentation.
    */
    'endpoints' => [
        'control_number' => env('GEPG_CONTROL_NUMBER_ENDPOINT', '/bill/20/submission'),
        'validate' => env('GEPG_VALIDATE_ENDPOINT', '/api/payment/validate'),
        'callback_path' => env('GEPG_CALLBACK_PATH', '/api/v1/payments/callback'),
    ],

];

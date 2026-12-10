<?php
// Real file: <home>/domains/<domain>/arthrosoin-private/config.php (outside public_html). Never commit it.
return [
    'db' => [
        'driver' => 'mysql',          // mysql | sqlite
        'host'   => '127.0.0.1',
        'port'   => 3306,
        'name'   => 'u000000000_arthro',
        'user'   => 'u000000000_arthro',
        'pass'   => 'CHANGE_ME',
    ],
    // bcrypt hash of the back-office password: php -r "echo password_hash('your-password', PASSWORD_DEFAULT);"
    'admin_user' => 'admin',
    'admin_password_hash' => '',
    'app_secret' => 'CHANGE_ME_TO_A_LONG_RANDOM_STRING',
    // Google Sheet (same Apps Scripts as the other shops; do not change the scripts)
    'sheet_url'   => 'https://script.google.com/macros/s/XXXX/exec',  // order sheet script
    'sheet_token' => 'XXXX',
    'cc_url'      => 'https://script.google.com/macros/s/YYYY/exec',  // Fake orders / UTM script
    'cc_key'      => 'YYYY',
    'debug' => false,
];

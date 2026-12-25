<?php
// Set these in Vercel > Settings > Environment Variables. No secrets in this file.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'taskpay');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_SSL', getenv('DB_SSL') === '1');
// Same public web key as firebase-config.js
define('FIREBASE_API_KEY', 'AIzaSyD9f54hYa-TfzAOgFeZJ1MbMMogyyPWtPk');

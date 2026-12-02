<?php
/* Copy to config.php on the server. config.php is never committed to git. */
return [
    // One-time code needed to create the first admin account at /admin.html.
    // After an admin exists, setup is closed and this code does nothing.
    'setup_key'    => 'CHANGE-ME',
    'notify_email' => 'sales@customleatherapron.com', // where new order / message alerts go
    'from_email'   => 'orders@customleatherapron.us', // sender address for store emails
];

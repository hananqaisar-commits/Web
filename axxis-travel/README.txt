Axxis Travel — PHP application

The application keeps the starter's query-string routes, PDO MySQL database,
GBP pricing and quote workflow. Read ../README.md for configuration, migration,
HAProxy, browser tests and the remaining launch checks.

Fresh database: import schema.sql.
Existing Axxis starter database: back up first, then import upgrade.sql only.
Configure UMRAH_CONFIG with the absolute path to a private PHP file based on
config.example.php. The original local config.php location is also supported.

Visitors submit quote enquiries as guests. Staff use ?page=Admin to manage
enquiries and moderate genuine reviews for completed journeys. Check consent
and content before publishing.

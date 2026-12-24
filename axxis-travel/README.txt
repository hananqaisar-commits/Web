UmrahCare — PHP application

The application keeps the starter's query-string routes, PDO MySQL database,
GBP pricing and quote workflow. Read ../README.md for configuration, migration,
HAProxy, browser tests and the remaining launch checks.

Fresh database: import schema.sql.
Existing Axxis starter database: back up first, then import upgrade.sql only.
Configure UMRAH_CONFIG with the absolute path to a private PHP file based on
config.example.php. The original local config.php location is also supported.

The customer dashboard shows enquiries submitted from the signed-in account.
An enquiry does not reserve capacity or collect money. Only completed journeys
can receive a review. Check consent and content before publishing via ?page=Admin.

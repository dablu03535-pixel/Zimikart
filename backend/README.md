# Zimikart Backend

PHP REST API foundation for the Zimikart marketplace.

## Requirements
- PHP 8.4 or newer
- PDO and PDO MySQL extension for database connectivity
- MySQL 8+ or compatible MariaDB

## Local development

From the backend directory:

php -S 127.0.0.1:8000 -t public

Health endpoint:

GET /api/health

## Important
- Never commit `.env` or production credentials.
- Configure the web server document root to `backend/public`.
- Do not expose config, database, or source directories publicly.
- Database, authentication, authorization and payment routes are not implemented yet.

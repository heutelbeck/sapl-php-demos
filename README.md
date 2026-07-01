# sapl-php-demos

Demonstration Symfony application for [sapl-php](https://github.com/heutelbeck/sapl-php), the SAPL Policy Enforcement Point for PHP and Symfony. It enforces SAPL policies on controller and service methods against a SAPL Node (PDP).

## Running

The demo is self-contained. It brings up its own SAPL Node and Keycloak with Docker.

```
docker compose up -d
composer install
php -S 127.0.0.1:3000 -t public public/index.php
```

The application then listens on http://localhost:3000. It enforces against the PDP on http://localhost:8443 (`SAPL_PDP_BASE_URL` in `.env`), and Keycloak runs on http://localhost:8080 (realm `demo`) to mint the tokens used by the export endpoints.

## What it demonstrates

- `#[PreEnforce]` and `#[PostEnforce]` on controller and service methods
- Constraint handlers: content filtering, access logging, field redaction, resource replacement, advice
- `#[StreamEnforce]` streaming enforcement (till-denied, silent-suspending, observed-suspending)
- JWT export, where the raw bearer token is forwarded to the PDP as a secret and the policy decodes it
- Doctrine ORM query rewriting through the `sql:queryRewriting` obligation

The policies live in `policies/` and are loaded by the SAPL Node.

## License

Apache-2.0

# Admin bootstrap

## 1) Apply migrations

```bash
php scripts/migrate.php
```

## 2) Configure one-time bootstrap token

Set environment variable before running bootstrap script:

```bash
set NEXUS_ADMIN_BOOTSTRAP_TOKEN=your_strong_token_here
```

Use a unique random value and do not commit it.

## 3) Grant first admin

By email:

```bash
php scripts/create_admin.php --email=user@example.com --token=your_strong_token_here
```

By tag:

```bash
php scripts/create_admin.php --user-tag=some_tag --token=your_strong_token_here
```

## 4) Verification

Check `users.is_admin = 1` for target user and `admin_audit_log` record with `action_type = bootstrap_admin`.

## 5) Security notes

- Script runs only in CLI (`PHP_SAPI=cli`).
- Token check uses constant-time compare.
- After first bootstrap, rotate or clear `NEXUS_ADMIN_BOOTSTRAP_TOKEN`.

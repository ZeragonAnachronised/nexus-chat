# Rollout checklist

## Stage 1 - schema and compatibility

1. Run migrations:
   - `php scripts/migrate.php`
2. Verify new columns/tables:
   - `users.is_admin`, `users.is_blocked`
   - `message_reports`, `message_attachments`, `admin_audit_log`
   - crypto columns in `private_messages`, `group_messages`
3. Open app and run smoke messaging scenarios.

## Stage 2 - encryption switch and backfill

1. Configure message encryption key:
   - `NEXUS_MSG_KEY_V1=<strong-random-secret>`
2. Run crypto smoke:
   - `php scripts/smoke_crypto.php`
3. Backfill old plaintext rows:
   - `php scripts/backfill_encrypt_messages.php`
4. Validate random samples in DB have `message_ciphertext` and `message_text IS NULL`.

## Stage 3 - moderation and admin workflows

1. Bootstrap first admin:
   - `php scripts/create_admin.php --email=... --token=...`
2. Verify admin page:
   - `/admin/index.php`
3. Verify report flow:
   - user sends complaint on message;
   - admin sees open report;
   - admin blocks user or dismisses.
4. Confirm blocked user cannot send/create/manage chat actions.

## Rollback strategy

- Keep old endpoints/URLs unchanged.
- If necessary, temporarily stop backfill and keep legacy read fallback in `get_chat_messages.php`.
- Disable admin actions operationally (access restriction) while investigating incidents.

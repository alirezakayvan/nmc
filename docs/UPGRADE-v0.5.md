# NMC 0.5 — workflow path and archive

Apply only on v0.4. Back up source, database and attachments first. No migration or seed is required. In development mode, extract the patch into the project directory, then run:

```
docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --no-build
docker compose -f docker-compose.yml -f docker-compose.dev.yml exec app php artisan optimize:clear
```

If PHP OPcache retains old code, restart app and nginx using the same two compose files. Reload the browser (Ctrl+F5). Layout asset URLs include v=0.5.0. Without development mounts, rebuild app once or enable mounts. Do not remove volumes. Existing records remain unchanged until explicitly edited.

## Behavior
- Edit a completed device and optionally archive it in the same transaction. Existing archive restrictions and audit history are retained.
- Device workflow shows only assigned stages. Insert using plus at a chosen gap, select an active unassigned stage, weight, and required flag. Existing relative order and dependency identities are preserved. Template definitions are not changed. Stage settings can be edited only before execution. Deletion is restricted to optional, untouched stages without dependencies. No automatic cleanup of legacy device stages.
- Suppliers were explicitly requested in the pilot document filter requirements, but no explicit supplier header was found in the sample workbook. The business meaning remains unresolved. The existing relation and filters are preserved, selection is collapsed and optional, and empty values are hidden from detail.
- Open operation panels use the normal panel theme; only closed creation header uses the accent.

## Verification
PHP syntax and JavaScript syntax checked. Feature regression test added to CompactUiTest (requires dedicated migrated and seeded MySQL database ending in _test). No vendor directory or Composer/Docker runtime available; full Laravel, Blade and browser execution not verified.

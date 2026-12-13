# v0.6 upgrade
Back up source, DB and attachments. Extract patch at project root. No migration or seed needed.
Use `docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d` (omit --no-build on old Compose).
If old Compose rejects --no-build, use the existing running container image explicitly:

```
export NMC_DEV_IMAGE=$(docker inspect -f '{{.Config.Image}}' nmc-app)
docker image inspect "$NMC_DEV_IMAGE" >/dev/null
```

The override now supplies an explicit image name. After exporting the existing image name, run `docker compose -f docker-compose.yml -f docker-compose.dev.yml up -d --no-build` (or omit --no-build). If Compose still fails, use `docker compose -f docker-compose.yml up -d` then `bash scripts/publish-dev.sh` to copy source into the existing container without building. This is ephemeral when the container is recreated. Do not copy if mounts point to a different project. No `down -v`.

Set optional metadata in .env: NMC_DEVELOPER, NMC_ORGANIZATION, NMC_SUPPORT. Recreate app if changing env_file (no build required on compatible Compose). Avoid exposing personal details unnecessarily.

Help diagrams are schematic, not real runtime screenshots. Audit shows existing stored fields, not fabricated historical information.

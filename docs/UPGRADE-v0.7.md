# NMC 0.7.0
Patch requires 0.6.0. Back up source, database and storage before overlaying the ZIP. No migration or seed needed. Existing Compose and .env are unchanged.

From the project directory, extract the patch with unzip -o, then run `bash scripts/publish-dev.sh` on the existing running app (or use existing correctly configured bind mounts). If PHP OPcache is stale, `docker restart nmc-app`. The nginx service serves public/ from host in the supplied Compose. Check `/app.css?v=0.7.0` over HTTP against host public/app.css, and refresh the browser. Do not recreate an old image after publishing unless you republish or enable mounts.

Help replacements are stored under storage/app/private/help-images, accessible via authenticated routes. Only active admins can upload. PNG/JPEG/WebP, 5 MiB, max 6000 px each dimension and 20 MP. The original shipped images are retained. Back up storage alongside DB. Uploaded screenshots should not contain confidential information.

PHP syntax and JS parsing checked; Laravel integration tests provided but not executed (vendor unavailable).

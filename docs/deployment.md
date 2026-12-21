# Deployment

## Images

```bash
make image IMAGE=ghcr.io/vasary-lab/coins-inventory TAG=<tag>
make image-check IMAGE=ghcr.io/vasary-lab/coins-inventory TAG=<tag>
make push IMAGE=ghcr.io/vasary-lab/coins-inventory TAG=<tag>
```

All builds use `.docker/Dockerfile`, target `production`. PHP 8.5.13, FrankenPHP 1.14.1, Composer 2.11.3
and development Xdebug 3.5.3 are pinned. The development target includes Composer and
Xdebug; the vendor stage installs locked production dependencies; app-build uses a COPY allowlist, warms the
prod cache and compiles the assets — `tailwind:build --minify` (downloads the Tailwind binary, so the build needs
network access), `importmap:install`, `asset-map:compile` into `public/assets` — then deletes `var/tailwind`;
production runs as non-root with dev tools excluded. Common and environment-specific
PHP settings live in `.docker/php/`. Caddy state directories and `var/` are writable; application code is not.

`.docker/Dockerfile.dockerignore` and the matching root `.dockerignore` exclude local env files, secrets,
Git/IDE state, tests, QA, docs, deployment tooling, `bin/release.php`, `assets/vendor` and `public/assets` from the
build context. Symfony's empty `.env` stub
is created inside the image. No Messenger worker image is needed until messaging is implemented.

Production requires `APP_SECRET`, `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD` (production's `env` reads it from the
`REDIS_PASSWORD` key of `coins-inventory-config`, so a `DB_PASSWORD` in `.env.prod` is ignored), and for sign-in and the API
`OIDC_ISSUER`, `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET`, `OIDC_ALLOWED_GROUP`, `API_KEY` (see
[identity](modules/identity.md#configuration)). `TRUSTED_PROXIES` is optional. In production they are in the
`coins-inventory-config` secret (`.env.prod`); preview mounts a Secret of the same name the same way
(`volumes` in `.deployment/chart/values-preview.yaml`).
Preview runs in its own namespace `coins-inventory-pr-<number>`, so that Secret must exist there (the mount is not
optional, the pod waits for it); the chart creates it from a SOPS-encrypted resource (see "Preview Secret delivery"). Besides
the sign-in settings it holds `APP_SECRET`, `DB_HOST`, `DB_PORT` and `DB_USER`. The Redis password has one source in
both environments: the `REDIS_PASSWORD` key of `coins-inventory-config`. The Redis operator reads it through
`redis.secret.existingSecret` and the application through `DB_PASSWORD` in `env`; the chart creates no Redis Secret and
`redis.enabled` without `existingSecret` fails the render. Preview's `env` keeps only `APP_DEBUG` and `DB_PASSWORD`. Without the
variables the container starts but nobody can sign in and every API call is refused.
`APP_ENV=prod`, `APP_DEBUG=0` and HTTP serving on port 80 are image defaults.
Logs go to stderr (Symfony JSON logging); health probes use `/api/maintenance/health`.
Podman defaults to OCI output and warns that Docker HEALTHCHECK metadata is omitted. Docker-built
images retain it; the existing Kubernetes HTTP probes are independent of image HEALTHCHECK metadata.

### Preview Secret delivery (SOPS)

`.deployment/chart/templates/sops-secret.yaml` renders a SOPS-encrypted `SopsSecret`
(isindir/sops-secrets-operator) from the chart file named by `sopsSecret.file`, so each preview namespace gets
`coins-inventory-config` from Git. The operator decrypts the resource in the cluster with an age key that exists only
there; nothing is decrypted in CI or in the Argo CD repo-server. The file is emitted unchanged, because SOPS checks a
MAC over the whole document. It is off by default (`sopsSecret.enabled`), and turning it on without the file fails the
render by design.

The cluster must provide, outside this repository: the operator with its CRD, the age private key, and an Argo CD
project that allows the `SopsSecret` kind (`SkipDryRunOnMissingResource` is already set on the previews).
The age recipients in `.deployment/.sops.yaml` correspond to the two identities stored in
`geron/helm/secrets/sops-age-key.sops.yaml`; both identities can decrypt the inventory secret files.

The chart includes `.deployment/chart/secrets/coins-inventory-preview.sops.yaml` and
`.deployment/chart/secrets/coins-inventory-production.sops.yaml`. Both are `SopsSecret` resources
(`apiVersion: isindir.github.com/v1alpha3`) named `coins-inventory-config`, with a `secretTemplates` entry that
creates a Secret of the same name containing `REDIS_PASSWORD` and `.env.prod`. The corresponding values files set
`sopsSecret.file` to paths relative to the chart. `.deployment/.sops.yaml` holds the encryption rules; `sops` finds it
from `.deployment/`, or pass `--config .deployment/.sops.yaml` from elsewhere.

## Quote recorder

`.deployment/chart/templates/cronjob-quotes.yaml` is a CronJob that runs `php bin/console market:record-quote` from the
application image with the application's `env`, `volumes` and `volumeMounts` (so, in production, the same
`.env.prod` secret). It is off by default (`quoteRecorder.enabled`), on in `values-production.yaml`, hourly
(`quoteRecorder.schedule`), `concurrencyPolicy: Forbid`, one retry. Its pods are labelled
`app.kubernetes.io/name: <chart>-quotes`, which neither the Service nor the Deployment selects, so they get no traffic.
It needs only the Redis settings and outbound access to xaus.com. Preview does not enable it. See
[market](modules/market.md#recording-prices-on-a-schedule).

## Preview seed

`.deployment/chart/templates/job-seed.yaml` is a Job that runs `php bin/console inventory:seed` from the
application image with the application's `env`, `volumes` and `volumeMounts`. It carries the ArgoCD hook annotations
`PostSync` (it runs after each sync, once the Deployment is healthy) and `BeforeHookCreation` (the previous Job is
deleted first). It is off by default (`seed.enabled`) and on only in `values-preview.yaml`, so production never
renders it. Every preview has its own Redis, so the generated coins reach nothing else. Preview's Redis is not persistent (`redis.storage.enabled: false`: no PVC, the operator runs it without a volume), so a recreated or restarted preview starts empty and the seed job refills it. The command replaces the
inventory, so every sync (each push to the PR) resets coins added or edited on the preview. Its pods carry `app.kubernetes.io/name: <chart>-seed`, which neither the
Service nor the Deployment selects.

## Existing delivery

- `.github/workflows/qa.yml` runs `make init` then `make qa` on PRs and pushes to main.
- `publish.yml` builds production images on main/tags; `preview.yml` builds images for same-repository PRs.
  Both use the same `.docker/Dockerfile` production target as local builds.
  The preview ApplicationSet polls open PRs every 60 seconds and follows the latest head commit.
  Each PR uses `https://pr-<number>-preview-coin-inventory.vasary.org` for its ingress host and TLS certificate.
- `static.yml` publishes the Helm chart repository and existing `docs/index.html` / changelog on tags.
- `.deployment/chart/` contains the existing Helm chart and preview/production values.
- `.deployment/argocd/` contains the production/preview ArgoCD resources, with its encrypted GitHub token in `argocd/secrets/`; chart secrets live in `.deployment/chart/secrets/`.
  Apply or update the Argo CD token separately with `make deploy-argocd-github-secret` (Kubernetes context `geron`).

## GitHub cleanup

`.github/workflows/cleanup.yml` runs daily at 03:17 UTC and can be run manually with `dry_run` on by default.
Its image job removes GHCR versions whose tags no longer match a live branch, Git tag, or the head of an open
same-repository PR. Release images remain available for rollback. It inspects retained image indexes to protect their
untagged platform and attestation manifests, then removes unreferenced untagged versions after a 24-hour grace period.
The workflow uses `GITHUB_TOKEN` with `packages: write`; the `coins-inventory` package must grant this
repository admin access under **Package settings → Manage Actions access** for version deletion.

The run job deletes completed Actions runs older than seven days using `actions: write`. Since it runs daily, an old
run can remain visible for up to another day. For native seven-day retention of runs, logs and artifacts, a repository
admin can set **Settings → Actions → General → Artifact and log retention** to `7`, or run:

```bash
gh api -X PUT repos/vasary-lab/coins-inventory/actions/permissions/artifact-and-log-retention -F days=7
```

The production Application tracks the newest SemVer Git tag greater than `1.2.6`; changes on `main` alone do not
sync it. The selected tag supplies the chart and its production values, while `sha-$ARGOCD_APP_REVISION` selects the
image built from that commit. Until the first matching tag is pushed, ArgoCD cannot resolve the production source.
Tag `1.2.6` is excluded because it lacks `values-production.yaml` and the full-SHA image tag.

The QA workflow reports the gate but does not change repository branch-protection settings. Configure QA as
a required merge check in the hosting service. Existing image publishing remains independent of QA workflow
completion; deploying or changing that policy is a separate action.

Current production Helm values mount the externally managed `coins-inventory-config` Secret as `.env.prod`.
This compatibility mechanism remains in place. The reference's target is platform-injected environment
variables; converting the Secret/chart is separate work and must preserve the running deployment.
No cluster resources are applied and no image is pushed by an ordinary `make qa` or `make image`.

Apply the encrypted production Secret from the repository with:

```bash
set -o pipefail
sops -d .deployment/secrets/coins-inventory.sops.yaml | kubectl --context geron apply -f -
```

The production Deployment carries `secret.reloader.stakater.com/reload` on its own metadata, so the cluster's
Reloader rolls the pods when the Secret data changes. The `.env.prod` file uses a `subPath` mount, which needs a
new pod to pick up updated contents. Until the chart change reaches production in a release, restart the existing
Deployment after applying the Secret:

```bash
kubectl --context geron -n coins-inventory rollout restart deployment/coins-inventory
kubectl --context geron -n coins-inventory rollout status deployment/coins-inventory
```

The production Secret is stored at `.deployment/secrets/coins-inventory.sops.yaml`. Its encrypted `.env.prod`
contains the Authentik issuer (`https://auth.vasary.org/application/o/coin-inventory/`), client ID
`coin-inventory`, allowed group `coin-inventory-users`, the client secret matching Authentik's
`COIN_INVENTORY_OAUTH_CLIENT_SECRET`, and an API key. The Authentik provider must register the exact redirect URI
`https://coin-inventory.vasary.org/login/callback`; the site root is only the application's launch URL.
When rotating the client secret, update both SOPS files together. The encrypted Secret must be applied to the
cluster before the production pods can use the new values; the Helm chart references an existing Secret.

## Releases

A release is made from GitHub and goes through a pull request; nothing lands on `main` unreviewed.

1. **Run "Release"** (`.github/workflows/release.yml`, Actions → Release → Run workflow, on `main`). `bump` can only raise
   the version that `bin/release.php` derives from the Conventional Commits since the last tag (`feat` → minor, `!` or
   `BREAKING CHANGE` → major, else patch). With `dry_run` (the default) it only prints the version and the notes in the
   run summary.
2. Without `dry_run` it runs `php bin/release.php --ci` (changelog only: no commit, no tag), pushes `release/X.Y.Z` and
   opens the pull request **`chore(release): X.Y.Z`** whose body is the notes of the version.
3. **Merge it as a squash with the title kept.** `.github/workflows/tag-release.yml` sees the `chore(release): ` commit
   on `main`, tags it `X.Y.Z` and creates the GitHub Release from the matching section of `docs/CHANGELOG.md`.
4. The tag starts `publish.yml`, which builds and pushes the image `X.Y.Z` and `sha-<commit>` to ghcr. ArgoCD then
   automatically syncs production from the newest matching Git tag. The image build and sync are independent, so
   the pod may wait for the image if ArgoCD syncs first.

`RELEASE_TOKEN` must exist as a repository secret: a personal access token with write access to contents and pull
requests. The built-in `GITHUB_TOKEN` is not enough, because a tag it pushes starts no other workflow. Only commits
whose subject is a Conventional Commit reach the changelog; others are skipped.

To see what the next release would be, run the workflow with `dry_run`. The development image has no Git, so
`make composer c="code:release"` does not work there; the script is plain PHP and needs only Git and a clean tree on a
host that has both. Without `--ci` it makes the commit and the tag itself; do that only on purpose.
The infrastructure migration does not create commits, tags, releases or deployments.

#!/usr/bin/env python3
"""Remove GHCR versions without live refs and completed Actions runs older than seven days."""

import argparse
import json
import os
import re
import subprocess
from datetime import datetime, timedelta, timezone
from urllib.error import HTTPError
from urllib.parse import quote
from urllib.request import Request, urlopen


def api(method, path, token):
    request = Request(
        f"{os.environ.get('GITHUB_API_URL', 'https://api.github.com')}{path}",
        headers={
            "Accept": "application/vnd.github+json",
            "Authorization": f"Bearer {token}",
            "X-GitHub-Api-Version": "2022-11-28",
        },
        method=method,
    )

    try:
        with urlopen(request, timeout=30) as response:
            body = response.read()
    except HTTPError as error:
        raise RuntimeError(f"{method} {path}: HTTP {error.code}: {error.read().decode()}") from error

    return json.loads(body) if body else None


def pages(path, token, key=None):
    page = 1

    while True:
        separator = "&" if "?" in path else "?"
        result = api("GET", f"{path}{separator}per_page=100&page={page}", token)
        items = result[key] if key else result
        yield from items

        if len(items) < 100:
            break

        page += 1


def branch_tag(name):
    return re.sub(r"[^a-z0-9._-]+", "-", name.lower()).strip("-.")


def keep_image_tags(repo, token):
    keep = set()

    for branch in pages(f"/repos/{repo}/branches", token):
        sha = branch["commit"]["sha"]
        keep.update((branch_tag(branch["name"]), f"sha-{sha}", f"sha-{sha[:7]}"))

    for tag in pages(f"/repos/{repo}/tags", token):
        sha = tag["commit"]["sha"]
        keep.update((tag["name"], f"sha-{sha}", f"sha-{sha[:7]}"))

        if re.fullmatch(r"v\d+\.\d+\.\d+(?:[-+].+)?", tag["name"]):
            keep.add(tag["name"][1:])

    for pull in pages(f"/repos/{repo}/pulls?state=open", token):
        head = pull["head"]

        if not head["repo"] or head["repo"]["full_name"] != repo or head["ref"].startswith("release/"):
            continue

        keep.add(f"pr-{pull['number']}-{head['sha']}")

    return keep


def manifest_children(repo, root_digests):
    """Find every manifest referenced by a retained image index."""
    reachable = set(root_digests)
    inspected = set()
    pending = list(root_digests)

    while pending:
        digest = pending.pop()

        if digest in inspected:
            continue

        inspected.add(digest)
        result = subprocess.run(
            ["docker", "buildx", "imagetools", "inspect", "--raw", f"ghcr.io/{repo}@{digest}"],
            check=True,
            capture_output=True,
            text=True,
            timeout=60,
        )
        manifest = json.loads(result.stdout)

        for child in manifest.get("manifests", []):
            child_digest = child["digest"]
            reachable.add(child_digest)

            if child["mediaType"] in (
                "application/vnd.oci.image.index.v1+json",
                "application/vnd.docker.distribution.manifest.list.v2+json",
            ):
                pending.append(child_digest)

    return reachable


def stale_image(version, keep, reachable, cutoff):
    tags = version.get("metadata", {}).get("container", {}).get("tags", [])

    if tags:
        return not any(tag in keep for tag in tags)

    digest = version.get("name", "")
    created_at = version.get("created_at")

    if not re.fullmatch(r"sha256:[0-9a-f]{64}", digest) or not created_at:
        return False

    created = datetime.fromisoformat(created_at.replace("Z", "+00:00"))
    return digest not in reachable and created < cutoff


def cleanup_images(repo, token, dry_run):
    owner, package = repo.split("/", 1)
    owner_type = api("GET", f"/repos/{repo}", token)["owner"]["type"]
    scope = "orgs" if owner_type == "Organization" else "users"
    path = f"/{scope}/{quote(owner)}/packages/container/{quote(package, safe='')}/versions"
    keep = keep_image_tags(repo, token)
    versions = list(pages(path, token))
    roots = {
        version["name"]
        for version in versions
        if any(tag in keep for tag in version.get("metadata", {}).get("container", {}).get("tags", []))
    }

    if not roots or any(not re.fullmatch(r"sha256:[0-9a-f]{64}", digest) for digest in roots):
        raise RuntimeError("Cannot identify retained GHCR image digests; refusing to delete versions")

    reachable = manifest_children(repo, roots)
    cutoff = datetime.now(timezone.utc) - timedelta(days=1)

    for version in versions:
        if not stale_image(version, keep, reachable, cutoff):
            continue

        tags = version["metadata"]["container"]["tags"]
        label = ", ".join(tags) if tags else version["name"]
        print(f"{'Would delete' if dry_run else 'Deleting'} GHCR version {version['id']}: {label}", flush=True)

        if not dry_run:
            api("DELETE", f"{path}/{version['id']}", token)


def stale_run(run, cutoff):
    created = datetime.fromisoformat(run["created_at"].replace("Z", "+00:00"))
    return run["status"] == "completed" and created < cutoff


def cleanup_runs(repo, token, dry_run):
    cutoff = datetime.now(timezone.utc) - timedelta(days=7)
    runs = list(pages(f"/repos/{repo}/actions/runs", token, key="workflow_runs"))

    for run in runs:
        if not stale_run(run, cutoff):
            continue

        print(f"{'Would delete' if dry_run else 'Deleting'} workflow run {run['id']} ({run['created_at']})", flush=True)

        if not dry_run:
            api("DELETE", f"/repos/{repo}/actions/runs/{run['id']}", token)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("resource", choices=("images", "runs"))
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args()
    repo = os.environ["GITHUB_REPOSITORY"]
    token = os.environ["GITHUB_TOKEN"]
    dry_run = args.dry_run or os.environ.get("DRY_RUN", "false").lower() == "true"

    if args.resource == "images":
        cleanup_images(repo, token, dry_run)
    else:
        cleanup_runs(repo, token, dry_run)


if __name__ == "__main__":
    main()

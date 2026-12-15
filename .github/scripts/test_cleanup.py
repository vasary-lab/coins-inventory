import unittest
from datetime import datetime, timezone
from unittest.mock import patch

import cleanup


class CleanupTest(unittest.TestCase):
    def test_keeps_only_live_image_refs(self):
        sha = "a" * 40
        release_sha = "b" * 40
        pull_sha = "c" * 40

        def fake_pages(path, _token):
            if path.endswith("/branches"):
                return [{"name": "main", "commit": {"sha": sha}}, {"name": "fix/update", "commit": {"sha": sha}}]

            if path.endswith("/tags"):
                return [{"name": "v1.3.0", "commit": {"sha": release_sha}}]

            return [
                {"number": 7, "head": {"sha": pull_sha, "ref": "fix/update", "repo": {"full_name": "team/app"}}},
                {"number": 8, "head": {"sha": pull_sha, "ref": "release/1.3.0", "repo": {"full_name": "team/app"}}},
                {"number": 9, "head": {"sha": pull_sha, "ref": "feature", "repo": {"full_name": "fork/app"}}},
            ]

        with patch.object(cleanup, "pages", side_effect=fake_pages):
            keep = cleanup.keep_image_tags("team/app", "token")

        self.assertTrue({"main", "fix-update", f"sha-{sha}", "v1.3.0", "1.3.0", f"sha-{release_sha}", f"pr-7-{pull_sha}"} <= keep)
        self.assertNotIn(f"pr-8-{pull_sha}", keep)
        self.assertNotIn(f"pr-9-{pull_sha}", keep)

    def test_deletes_only_tagged_versions_without_live_refs(self):
        keep = {"main", "1.3.0", "pr-7-" + "c" * 40}

        def version(tags):
            return {"metadata": {"container": {"tags": tags}}}

        self.assertFalse(cleanup.stale_image(version([]), keep))
        self.assertFalse(cleanup.stale_image(version(["sha-old", "main"]), keep))
        self.assertFalse(cleanup.stale_image(version(["latest", "1.3.0"]), keep))
        self.assertFalse(cleanup.stale_image(version(["pr-7-" + "c" * 40]), keep))
        self.assertTrue(cleanup.stale_image(version(["pr-6-" + "d" * 40]), keep))
        self.assertTrue(cleanup.stale_image(version(["sha-old"]), keep))

    def test_deletes_only_completed_runs_older_than_seven_days(self):
        cutoff = datetime(2026, 12, 15, tzinfo=timezone.utc)
        self.assertTrue(cleanup.stale_run({"status": "completed", "created_at": "2026-12-14T23:59:59Z"}, cutoff))
        self.assertFalse(cleanup.stale_run({"status": "completed", "created_at": "2026-12-15T00:00:00Z"}, cutoff))
        self.assertFalse(cleanup.stale_run({"status": "in_progress", "created_at": "2026-12-14T23:59:59Z"}, cutoff))


if __name__ == "__main__":
    unittest.main()

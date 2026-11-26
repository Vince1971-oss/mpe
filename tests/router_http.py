"""Vérification HTTP du routeur sur un serveur Apache démarré."""

import os
import unittest
from urllib.error import HTTPError
from urllib.request import HTTPRedirectHandler, build_opener

BASE = os.environ.get("MPE_TEST_BASE", "http://localhost/mpe").rstrip("/")


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None


opener = build_opener(NoRedirect())


def fetch(path):
    try:
        response = opener.open(BASE + path, timeout=10)
    except HTTPError as error:
        response = error
    with response:
        return response.status, response.read(), response.headers


class RouterTest(unittest.TestCase):
    def test_unknown_paths_and_routes(self):
        for path in (
            "/coucou",
            "/public/coucou",
            "/public/assets/missing-test.css",
            "/public/index.php?r=coucou",
            "/public/index.php?r=auth/login/extra",
            "/public/index.php?r=auth/login%21",
            "/public/index.php?r%5B%5D=auth",
        ):
            with self.subTest(path=path):
                status, content, _ = fetch(path)
                self.assertEqual(status, 404)
                self.assertIn("Page introuvable".encode(), content)
                self.assertIn(b"Se connecter", content)

    def test_valid_routes_and_asset(self):
        self.assertEqual(fetch("/public/index.php?r=auth/login")[0], 200)
        status, _, headers = fetch("/public/index.php?r=dashboard")
        self.assertEqual(status, 302)
        self.assertIn("auth%2Flogin", headers["Location"])
        self.assertEqual(fetch("/public/assets/css/app.css")[0], 200)


if __name__ == "__main__":
    unittest.main()

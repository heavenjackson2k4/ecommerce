import unittest

from app.services.vector_store_service import _build_qdrant_url


class QdrantUrlTests(unittest.TestCase):
    def test_builds_https_url_from_hostname_and_port(self):
        self.assertEqual(
            _build_qdrant_url("qdrant.example.com", 6333, True),
            "https://qdrant.example.com:6333",
        )

    def test_preserves_url_scheme_and_explicit_port(self):
        self.assertEqual(
            _build_qdrant_url("https://qdrant.example.com:7443/", 6333, False),
            "https://qdrant.example.com:7443",
        )

    def test_adds_port_to_hostname_with_path(self):
        self.assertEqual(
            _build_qdrant_url("qdrant.example.com/api", 6333, False),
            "http://qdrant.example.com:6333/api",
        )


if __name__ == "__main__":
    unittest.main()

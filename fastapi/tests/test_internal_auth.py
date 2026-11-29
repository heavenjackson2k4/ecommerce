import unittest
from unittest.mock import patch

from fastapi import HTTPException

from app.routers.service_auth import require_service_token


class ServiceTokenTests(unittest.TestCase):
    def test_accepts_matching_service_token(self):
        with patch("app.routers.service_auth.get_settings") as get_settings:
            get_settings.return_value.SERVICE_API_TOKEN = "shared-secret"
            self.assertIsNone(require_service_token("shared-secret"))

    def test_rejects_missing_or_invalid_service_token(self):
        with patch("app.routers.service_auth.get_settings") as get_settings:
            get_settings.return_value.SERVICE_API_TOKEN = "shared-secret"
            with self.assertRaises(HTTPException) as missing:
                require_service_token(None)
            with self.assertRaises(HTTPException) as invalid:
                require_service_token("wrong-secret")

        self.assertEqual(missing.exception.status_code, 401)
        self.assertEqual(invalid.exception.status_code, 401)

    def test_rejects_requests_when_service_token_is_not_configured(self):
        with patch("app.routers.service_auth.get_settings") as get_settings:
            get_settings.return_value.SERVICE_API_TOKEN = " "
            with self.assertRaises(HTTPException) as error:
                require_service_token("shared-secret")

        self.assertEqual(error.exception.status_code, 503)


if __name__ == "__main__":
    unittest.main()

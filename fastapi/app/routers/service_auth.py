import secrets
from typing import Annotated

from fastapi import Header, HTTPException

from app.config import get_settings


def require_service_token(
    token: Annotated[str | None, Header(alias="X-Service-Token")] = None,
) -> None:
    expected = get_settings().SERVICE_API_TOKEN.strip()
    if not expected:
        raise HTTPException(
            status_code=503,
            detail="Internal service authentication is not configured.",
        )
    if token is None or not secrets.compare_digest(
        token.encode("utf-8"),
        expected.encode("utf-8"),
    ):
        raise HTTPException(status_code=401, detail="Invalid service token.")

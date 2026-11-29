from datetime import datetime, timezone
from typing import Any, Dict, Optional
from uuid import UUID

from pydantic import BaseModel, Field, field_validator


class RecommendationEvent(BaseModel):
    event_id: UUID
    type: str = Field(
        pattern=(
            r"^(product\.(viewed|clicked|scrolled)|cart\.(added|updated|removed)|"
            r"search\.performed|wishlist\.(added|removed)|checkout\.started|"
            r"order\.placed|catalog\.product_synced|"
            r"recommendation\.(impressed|clicked)|product\.rated)$"
        )
    )
    timestamp: datetime
    user_id: Optional[int] = Field(default=None, gt=0)
    session_id: Optional[str] = Field(default=None, max_length=128)
    anonymous_id: Optional[UUID] = None
    payload: Dict[str, Any]
    version: int = Field(ge=1, le=1)

    @field_validator("timestamp")
    @classmethod
    def timestamp_must_be_timezone_aware(cls, value: datetime) -> datetime:
        if value.tzinfo is None or value.utcoffset() is None:
            raise ValueError("Event timestamp must include a timezone.")
        return value.astimezone(timezone.utc)

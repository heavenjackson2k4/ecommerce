from sqlalchemy import BigInteger, Column, DateTime, JSON, String

from app.database import Base


class InteractionEvent(Base):
    __tablename__ = "interaction_events"

    event_id = Column(String(36), primary_key=True)
    event_type = Column(String(100), nullable=False, index=True)
    user_id = Column(BigInteger, nullable=True, index=True)
    session_id = Column(String(128), nullable=True, index=True)
    anonymous_id = Column(String(36), nullable=True, index=True)
    payload = Column(JSON, nullable=False)
    occurred_at = Column(DateTime(timezone=True), nullable=False, index=True)
    received_at = Column(DateTime(timezone=True), nullable=False)

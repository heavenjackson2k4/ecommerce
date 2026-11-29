import unittest

from sqlalchemy import create_engine
from sqlalchemy.orm import sessionmaker

from app.database import Base
from app.models.product_feature import ProductFeature
from app.models.user_interaction import UserInteraction
from app.routers.recommendations import _popular_items


class PopularFallbackTests(unittest.TestCase):
    def setUp(self):
        self.engine = create_engine("sqlite:///:memory:")
        Base.metadata.create_all(bind=self.engine)
        self.db = sessionmaker(bind=self.engine)()

    def tearDown(self):
        self.db.close()
        Base.metadata.drop_all(bind=self.engine)
        self.engine.dispose()

    def test_fallback_only_returns_active_in_stock_products(self):
        self.db.add_all(
            [
                ProductFeature(
                    product_id=1,
                    category_id=10,
                    name="Seed",
                    product_type="CLOTH",
                    base_price=100,
                    stock_count=3,
                    is_active=True,
                ),
                ProductFeature(
                    product_id=2,
                    category_id=10,
                    name="Popular",
                    product_type="CLOTH",
                    base_price=120,
                    stock_count=2,
                    is_active=True,
                ),
                ProductFeature(
                    product_id=3,
                    category_id=10,
                    name="Inactive",
                    product_type="CLOTH",
                    base_price=120,
                    stock_count=4,
                    is_active=False,
                ),
                ProductFeature(
                    product_id=4,
                    category_id=10,
                    name="Out of stock",
                    product_type="CLOTH",
                    base_price=120,
                    stock_count=0,
                    is_active=True,
                ),
            ]
        )
        self.db.add(
            UserInteraction(
                user_id=42,
                product_id=2,
                interaction_type="add_to_cart",
                weight=3.0,
            )
        )
        self.db.commit()

        items = _popular_items(self.db, limit=4, exclude_ids=[1], category_id=10)

        self.assertEqual([item["product_id"] for item in items], [2])
        self.assertEqual(items[0]["reason"], "Sản phẩm phổ biến, còn hàng")


if __name__ == "__main__":
    unittest.main()

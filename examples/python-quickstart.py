"""Delivery Zone Bahrain B2B API — Python Quick Start."""
import os
import requests

BASE_URL = "https://deliveryzone.bh/api/v1"
HEADERS = {
    "X-API-Key": os.getenv("DELIVERYZONE_API_KEY", "YOUR_API_KEY"),
    "X-API-Secret": os.getenv("DELIVERYZONE_API_SECRET", "YOUR_API_SECRET"),
    "Content-Type": "application/json",
}


def estimate_delivery():
    resp = requests.post(
        f"{BASE_URL}/b2b/pricing/estimate",
        headers=HEADERS,
        json={
            "delivery_type": "normal",
            "vehicle_type": "bike",
            "pickup_lat": 26.2285,
            "pickup_lng": 50.5860,
            "destination_lat": 26.2154,
            "destination_lng": 50.5832,
        },
        timeout=15,
    )
    resp.raise_for_status()
    return resp.json()


def list_orders(limit: int = 10):
    resp = requests.get(
        f"{BASE_URL}/b2b/orders",
        headers=HEADERS,
        params={"limit": limit},
        timeout=15,
    )
    resp.raise_for_status()
    return resp.json()


if __name__ == "__main__":
    print("Estimate:", estimate_delivery())
    print("Orders:", list_orders())

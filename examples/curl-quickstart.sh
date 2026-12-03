#!/usr/bin/env bash
set -euo pipefail

BASE_URL="https://deliveryzone.bh/api/v1"
API_KEY="${DELIVERYZONE_API_KEY:-YOUR_API_KEY}"
API_SECRET="${DELIVERYZONE_API_SECRET:-YOUR_API_SECRET}"

echo "1) Fetching Bahrain cities catalog..."
curl -sS "${BASE_URL}/b2b/catalog/cities" \
  -H "X-API-Key: ${API_KEY}" \
  -H "X-API-Secret: ${API_SECRET}" | head -c 500
echo ""

echo "2) Estimating delivery price..."
curl -sS -X POST "${BASE_URL}/b2b/pricing/estimate" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: ${API_KEY}" \
  -H "X-API-Secret: ${API_SECRET}" \
  -d '{
    "delivery_type": "normal",
    "vehicle_type": "bike",
    "pickup_lat": 26.2285,
    "pickup_lng": 50.5860,
    "destination_lat": 26.2154,
    "destination_lng": 50.5832
  }'
echo ""

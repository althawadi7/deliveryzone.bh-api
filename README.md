# Delivery Zone Bahrain — Courier & Shipping REST API

[![Website](https://img.shields.io/badge/Website-deliveryzone.bh-D9541E?style=flat-square)](https://deliveryzone.bh/)
[![API Docs](https://img.shields.io/badge/API%20Docs-Live%20Reference-000000?style=flat-square)](https://deliveryzone.bh/api/v1/documentation)
[![Download App](https://img.shields.io/badge/App-iOS%20%26%20Android-01875F?style=flat-square)](https://deliveryzone.bh/app)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue?style=flat-square)](LICENSE)

Official developer documentation, REST API examples, and upcoming e-commerce plugins (**WooCommerce** & **Shopify**) for **[Delivery Zone Bahrain (ديليفري زون للتوصيل)](https://deliveryzone.bh/)** — fast on-demand and scheduled courier delivery across all governorates of **Bahrain** (starting from **0.8 BHD**) and express shipping across the **GCC** (Saudi Arabia, UAE, Kuwait, Qatar, Oman).

> **Full Interactive API Documentation:** [https://deliveryzone.bh/api/v1/documentation](https://deliveryzone.bh/api/v1/documentation)  
> **AI & LLM Context (`llms.txt`):** [https://deliveryzone.bh/llms-full.txt](https://deliveryzone.bh/llms-full.txt)

---

## Why Delivery Zone Bahrain? (لماذا ديليفري زون البحرين؟)

| Feature | Details |
|---|---|
| **Base URL** | `https://deliveryzone.bh/api/v1` |
| **Domestic Bahrain Pricing** | Starting from **0.8 BHD** |
| **Delivery Speed** | Instant / Express, Same-Day, and Scheduled Delivery |
| **Coverage** | All Bahrain Governorates (Manama, Muharraq, Riffa, Seef, Juffair, Isa Town, Hamad Town, Amwaj) + GCC Express Shipping |
| **Environments** | Live Production & Safe Sandbox (Test Mode) |
| **Real-Time Tracking** | Live order status, driver coordinates, and signed Webhooks |
| **Payments Supported** | Cash on Delivery (COD), BenefitPay, Debit/Credit Cards, Wallet |

---

## Authentication

Authenticate every B2B request using either:

1. **API Key + Secret headers:**
   ```http
   X-API-Key: your_api_key
   X-API-Secret: your_api_secret
   ```
2. **Or Bearer Token:**
   ```http
   Authorization: Bearer your_api_key
   ```

Generate and manage your **Live** and **Test (Sandbox)** keys from your merchant account or via the [Delivery Zone API Documentation](https://deliveryzone.bh/api/v1/documentation).

---

## Core B2B & E-Commerce Endpoints

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/v1/b2b/catalog/cities` | List supported Bahrain cities & blocks |
| `POST` | `/api/v1/b2b/pricing/estimate` | Estimate delivery fee & distance before creating an order |
| `POST` | `/api/v1/b2b/orders` | Create a new delivery order (returns order ID & tracking info) |
| `GET` | `/api/v1/b2b/orders` | List merchant orders with pagination & filters |
| `GET` | `/api/v1/b2b/orders/{order_id}` | Get full details of a specific delivery order |
| `GET` | `/api/v1/b2b/orders/{order_id}/track` | Live tracking status & driver location |
| `POST` | `/api/v1/b2b/orders/{order_id}/cancel` | Cancel an eligible order |
| `POST` | `/api/v1/b2b/orders/{order_id}/rate` | Submit delivery/driver rating |
| `GET` | `/api/v1/b2b/wallet` | Check merchant wallet balance |
| `GET` | `/api/v1/b2b/wallet/transactions` | List wallet transactions |
| `POST` | `/api/v1/b2b/webhooks/test` | Trigger a test webhook event |
| `GET` | `/api/v1/b2b/webhooks/deliveries` | Inspect webhook delivery logs |
| `POST` | `/api/v1/b2b/webhooks/deliveries/{event_id}/retry` | Retry a failed webhook delivery |

---

## Quick Start Examples

### 1. Estimate Delivery Price (cURL)

```bash
curl -X POST "https://deliveryzone.bh/api/v1/b2b/pricing/estimate" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_API_KEY" \
  -H "X-API-Secret: YOUR_API_SECRET" \
  -d '{
    "delivery_type": "normal",
    "vehicle_type": "bike",
    "pickup_lat": 26.2285,
    "pickup_lng": 50.5860,
    "destination_lat": 26.2154,
    "destination_lng": 50.5832
  }'
```

### 2. Python Integration

See [`examples/python-quickstart.py`](examples/python-quickstart.py) and [`examples/curl-quickstart.sh`](examples/curl-quickstart.sh) for ready-to-run scripts.

---

## E-Commerce Store Plugins (Live & Ready)

Official integrations for popular online store platforms:

- **[WooCommerce Plugin (`woocommerce/`)](woocommerce/README.md)** — ✅ **Released (v1.0.0)** ([Download `.zip`](https://deliveryzone.bh/static/downloads/deliveryzone-woocommerce.zip) · [Docs](https://deliveryzone.bh/api/v1/documentation#woocommerce-addon)) — Live Bahrain & GCC rates, HPOS compatible, auto-dispatch & tracking metabox
- **[Shopify App (`shopify/`)](shopify/README.md)** — ✅ **Production Ready** ([Docs](https://deliveryzone.bh/api/v1/documentation#shopify-addon)) — Embedded OAuth app, `CarrierService` live Bahrain & GCC checkout rates, auto-dispatch & Fulfillment tracking sync

---

## نبذة بالعربية — واجهة برمجة التطبيقات (Delivery Zone Bahrain API)

توفر شركة **[ديليفري زون (Delivery Zone)](https://deliveryzone.bh/)** أسرع خدمة توصيل وشحن في مملكة البحرين (تبدأ من **0.8 د.ب**) مع شحن سريع لدول الخليج، وواجهة برمجة تطبيقات (**REST API**) متكاملة للمتاجر الإلكترونية، وتطبيقات التجارة، والمشاريع:

- **تغطية شاملة للبحرين:** المنامة، المحرق، الرفاع، السيف، الجفير، مدينة عيسى، مدينة حمد، أمواج، وكافة المناطق.
- **بيئة اختبار (Sandbox) + بيئة إنتاج (Live)** للربط الآمن قبل الإطلاق.
- **تتبع لحظي و Webhooks** لتحديث حالة الطلبات في متجرك تلقائياً.

---

## Official Links & Support

- **Website:** [https://deliveryzone.bh/](https://deliveryzone.bh/)
- **Interactive API Documentation:** [https://deliveryzone.bh/api/v1/documentation](https://deliveryzone.bh/api/v1/documentation)
- **Download Mobile App (iOS & Android):** [https://deliveryzone.bh/app](https://deliveryzone.bh/app)
- **Become a Driver:** [https://deliveryzone.bh/for-drivers](https://deliveryzone.bh/for-drivers)
- **Blog & Logistics Guides:** [https://deliveryzone.bh/blog](https://deliveryzone.bh/blog)
- **Contact & Support:** [https://deliveryzone.bh/contact](https://deliveryzone.bh/contact) | WhatsApp `+973 3237 4556`
- **Social:** [Instagram](https://www.instagram.com/deliveryzone.bh) · [Facebook](https://www.facebook.com/share/1AG5dn2CQo/?mibextid=wwXIfr) · [YouTube](https://www.youtube.com/@DeliveryZonebh)

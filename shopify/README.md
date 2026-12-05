# Delivery Zone — Shopify App Integration

> **Status:** ✅ **Production Ready** — OAuth, Live CarrierService Rates, Auto-Dispatch & Fulfillment Sync

Connect your **Shopify** store with **[Delivery Zone Bahrain](https://deliveryzone.bh/)** to display live Bahrain courier rates (`Same-Day`, `Express Instant`, `Next-Day`) and GCC/worldwide multi-carrier shipping rates at checkout, automatically dispatch orders, and sync live tracking links back to Shopify.

## Install & Portal URLs
- **Install App:** `https://deliveryzone.bh/shopify/install?shop=YOUR-STORE.myshopify.com`
- **Embedded App Portal:** `https://deliveryzone.bh/shopify/app`
- **Full Documentation:** [https://deliveryzone.bh/api/v1/documentation#shopify-addon](https://deliveryzone.bh/api/v1/documentation#shopify-addon)

## Key Features
- **OAuth 2.0 (Expiring Offline Tokens):** Secure installation with automatic token refresh
- **Live Checkout Rates (`CarrierService`):** Shows Bahrain local delivery speeds (Bike or Car) and live GCC/international carrier quotes (DHL Express, FedEx, etc.)
- **Smart Bahrain Address Extraction:** Automatically parses Bahrain Block (`مجمع`), Road, Building, and GPS coordinates from customer checkout addresses
- **Automatic Fulfillment Sync:** Pushes `DZ-{id}` / shipment tracking numbers and live tracking URLs (`https://deliveryzone.bh/track/...`) back to Shopify orders
- **Built-In Sandbox Mode & Shipping Calculator:** Test Bahrain delivery & GCC shipping safely using `wsl_test_...` keys or the in-app Sandbox test buttons

## Important Shopify Setup Notes
1. **Carrier-Calculated Shipping (CCS):** Live checkout rates require CCS enabled on the Shopify store (included on Shopify **Advanced / Plus**, or Basic Annual / CCS add-on).
2. **Markets / Shipping Binding:** In **Shopify Admin → Markets → Bahrain / International → Shipping**, set **Type** to **`Carrier or app calculated`** and select **`Delivery Zone Bahrain & GCC (via app)`**.
3. **Product Weights & Bahrain Addresses:** Always enter accurate packed product weights (`kg`) and dimensions so international shipping quotes match pickup weights.

# Mzunguko wa Safirisha na Delivery Tracking - Mwongozo wa Kamili

## Muhtasari ya Mfumo

Mfumo huu unamfanya kazi sehemu zifuatazo:

```
1. BUYER akinunua & kulipia → Payment Completed
                          ↓
2. SHIPMENT CREATED AUTOMATICALLY
                          ↓
3. SELLER anakuta shipment katika "Pending Shipments" sa dashboard
                          ↓
4. SELLER anasasisha status: PICKED_UP → IN_TRANSIT → DELIVERED
                          ↓
5. BUYER anaangalia real-time tracking sa dashboard au shipment page
                          ↓
6. BUYER anakatika tracking hadi item ipikie
```

---

## Hatua 1: KUANDAA (Setup)

### Jinsi ya Kuandaa Database Tables

1. Fungua browser: `http://localhost/online%20auction%20system/init_shipments.php`
2. Kitu hicho kitaleta jina la kuomba "shipments", "shipment_events", n.k. tables
3. Ukikamiliki, utakuwa na ujumbe wa "Setup Complete!" 

### Vigezo vya Kufanya Kazi Baada ya Setup:
- ✅ Shipments table — Kuhifadhi taarifa za mzigo
- ✅ Shipment_events table — Kufuatilia updates ya status
- ✅ transactions table — Sasa ina shipment_id column
- ✅ uploads/pod folder — Para sa proof of delivery files

---

## Hatua 2: BUYER - KULIPIA & KUZALIFU SHIPMENT

### Mahali: `payment.php` (Ukishindwa Kulipia)

1. Buyer anakwenda kwenye **Payment Center** → **Pay Now**
2. Buyer anachagua **payment method** (M-Pesa, Airtel, Bank)
3. Buyer anazalifu **transaction reference** (lolote halisi au ukweli)
4. Buyer anaklik **Finish Payment**

### Nini Kilikamatia:
```
✓ Transaction status → "successful" / "completed"
✓ Item status → "closed"  
✓ SHIPMENT CREATED AUTOMATICALLY ← 🔥 Hii ni automatic!
✓ Shipment status initialized → "CREATED"
✓ Audit log recorded
```

### Kujua Shipment Iliundwa?
- Kwenda **Buyer Dashboard**
- Angalia sehemu ya **"My Shipments & Deliveries"**
- Utaona kitu kimoja tu zaidi na status **"CREATED"**

---

## Hatua 3: SELLER - KUSASISHA MZIGO

### Mahali: `seller_dashboard.php` (Seller sees "Pending Shipments to Send")

1. Seller anakwenda **Seller Dashboard**
2. Seller anakuta sehemu ya **"Pending Shipments to Send"**
3. Seller anaklik **"Update Status"** kwa shipment yoyote

### Ukiungua "Update Status":

**Sehemu ya "Update Status"** - Form ya kubadilisha:

```
1. New Status:
   - Awaiting Pickup
   - Picked Up          ← Seller anajua item ni tayari
   - In Transit         ← Item imesafiri
   - Out for Delivery   ← Karibu tufike
   - Delivered          ← Kumtokeza! ✓
   - Exception/Issue    ← Kama matatizo
   - Returned
   - Cancelled

2. Location (optional):
   "Dar es Salaam, Transit Hub" 
   "Nairobi, Regional Center"
   
3. Note (optional):
   "Item picked up successfully"
   "Delayed due to weather"
```

### Kufanya: Kubadilisha Status Mara kwa Mara

- **Asubuhi**: AWAITING_PICKUP → PICKED_UP (Item ikapokea na courier)
- **Jioni**: PICKED_UP → IN_TRANSIT (Safarini)
- **Kesho**: IN_TRANSIT → OUT_FOR_DELIVERY (Karibu tufike)
- **Saa Nyingine**: OUT_FOR_DELIVERY → DELIVERED (Kumtokeza!)

Kila mabadiliko yatasviswa ✓ kwa:
- Timestamp
- Location (kama iliwekwa)
- Note (kama iliyandikwa)

---

## Hatua 4: BUYER - KUFUATILIA TRACKING

### Mahali 1: Buyer Dashboard

```
Sehemu "My Shipments & Deliveries"
├─ Shows: Shipment ID, Seller, Delivery Address
├─ Status Badge (CREATED, PICKED_UP, IN_TRANSIT, DELIVERED)
└─ "Track" button → Fungua shipment page
```

### Mahali 2: Detailed Tracking Page (`public/shipments_ui.php?id=X`)

**Kilo kilichoonyeshwa:**
- Shipment ID
- Current Status (Green if DELIVERED)
- From address (pickup)
- To address (delivery)
- **Timeline** (all events with timestamps)

**Timeline Events:**
```
✓ [Shipment Created] — May 18, 2024 09:00 AM
✓ [Picked Up] — May 18, 2024 11:30 AM
   📍 Dar es Salaam, Main Office
   📝 Package handed to courier
   
✓ [In Transit] — May 18, 2024 04:00 PM
   📍 Morogoro, Distribution Hub
   📝 In transit to destination
   
✓ [Out for Delivery] — May 19, 2024 09:00 AM
   📍 Dar es Salaam, Local Branch
   📝 Out for delivery today
   
✓ [Delivered] — May 19, 2024 02:30 PM
   📝 Successfully delivered
```

---

## Statuses Zinamaanisha Nini?

| Status | Maana | Kwa Buyer |
|--------|-------|-----------|
| **CREATED** | Shipment just created after payment | Hatujasonga ✅ |
| **AWAITING_PICKUP** | Waiting for courier to pick up | Karibu na njia 📦 |
| **PICKED_UP** | Courier has picked it up | Safarini! 🚚 |
| **IN_TRANSIT** | On the way | Karibu tufike 🛣️ |
| **OUT_FOR_DELIVERY** | Driver left for delivery | Today! 👨‍🚚 |
| **DELIVERED** | Successfully delivered ✓ | Umesambasa! 🎉 |
| **EXCEPTION** | Problem occurred | Tatizo lipo ⚠️ |
| **RETURNED** | Item returned to sender | Imerudi | 
| **CANCELLED** | Shipment cancelled | Ubatilishwa ❌ |

---

## Mfano wa Kazi Kamili (Timeline)

### **Saa 9:00 AM**
- Buyer: Alibii item na kulipia → **$50**
- System: Zalifu shipment automatically
- Seller: Nakita pending shipment sa dashboard

### **Saa 10:30 AM**
- Seller: Anaklik "Update Status"
- Seller: Hubadilisha → **PICKED_UP**
- Seller: Anaweka note: "Item is at our office, ready"
- System: Saves event + timestamp
- Buyer: Nakita dashboard update (Shipment moving!)

### **Saa 04:00 PM**
- Seller: Updates → **IN_TRANSIT**
- Seller: Anaweka location: "Morogoro Distribution Center"
- Buyer: Nakita timeline event → 📍 Morogoro

### **Kesho 9:00 AM**
- Seller: Updates → **OUT_FOR_DELIVERY**
- Seller: Anaweka note: "Driver left this morning"
- Buyer: Nakita "Out for Delivery" badge

### **Kesho 2:30 PM**
- Seller: Updates → **DELIVERED**
- Seller: Anaweka note: "Delivered successfully"
- Buyer: Nakita ✓ **DELIVERED** badge 🎉
- Dashboard: Shipment imeondoka kwenye "Pending"

---

## Faili Zamaa (Key Files)

| Faili | Jinsi |
|------|-------|
| `payment.php` | Kubadilisha: Kuunda shipment after payment ✅ |
| `buyer_dashboard.php` | Kubadilisha: Kuongeza "My Shipments" section ✅ |
| `seller_dashboard.php` | Kubadilisha: Kuongeza "Pending Shipments" section ✅ |
| `api/shipment_helper.php` | **NEW** - Helper functions ✅ |
| `api/config.php` | Kubadilisha: Database name corrected ✅ |
| `api/shipments.php` | Kipokezi API endpoints (tayari) ✅ |
| `public/shipments_ui.php` | Kubadilisha: Buyer tracking page ✅ |
| `public/seller_shipments.php` | Kubadilisha: Seller status update page ✅ |
| `init_shipments.php` | **NEW** - Database setup ✅ |

---

## Kwa Nini Kilikamatia? (Database Flow)

### Payment Completion Trigger:
```php
// In payment.php after successful payment
$shipment_result = create_shipment_from_payment($pdo, 
    $transaction_id,     // Transaction ID
    $item_id,            // Item being purchased
    $buyer_id,           // Who's buying
    $seller_id,          // Who's selling
    $delivery_address    // Where to deliver
);
```

### Shipment Helper (api/shipment_helper.php):
```php
// Zalifu shipment moja
create_shipment_from_payment()

// Fetch shipments for buyer
get_buyer_shipments()

// Fetch pending shipments for seller
get_seller_pending_shipments()

// Get single shipment + events
get_shipment()
get_shipment_events()
```

---

## ⚙️ Msaada wa Kubadilike

Kama unataka kuongeza:
1. **Email notifications** - Pakia kwa notification helper
2. **SMS tracking** - Integrate na Twilio/Africastalking API
3. **Proof of Delivery** - Upload photos/signatures
4. **Pickup Points** - Use admin_pickup_points.php
5. **Carrier Integration** - Use webhooks (WEBHOOKS.md)

---

## ✅ Checklist ya Kuanza

- [ ] 1. Fungua `init_shipments.php` kuandaa tables
- [ ] 2. Buyer: Kufanya payment → Shipment auto-created
- [ ] 3. Buyer: Angalia dashboard "My Shipments"
- [ ] 4. Seller: Angalia dashboard "Pending Shipments"
- [ ] 5. Seller: Kubadilisha status → Buyer nakita live updates
- [ ] 6. Buyer: Kufuatilia sa tracking page

**Karibu!** 🎉 Mfumo wa delivery umejazwa!

# M-PESA STK Push - Quick Reference Card

## 🚀 File Structure

```
Ecommerce_Page/
├── api/
│   ├── mpesa_payment.php          ✅ REPLACE - Main STK Push handler
│   ├── mpesa_callback.php         ⭐ NEW - Receives payment confirmations
│   ├── check_payment_status.php   ⭐ NEW - AJAX status checker
│   └── test_callback.php          ⭐ NEW - Testing tool
├── config/
│   ├── mpesa_config.php          ✅ EXISTS - Your credentials
│   ├── config.php                ✅ EXISTS
│   └── database.php              ✅ EXISTS
├── logs/
│   └── mpesa_callbacks.log       ⭐ NEW - Auto-created by callback
└── checkout.php                   ✅ REPLACE - Better UI
```

---

## 🎛️ Testing Modes

| Mode | Setting | Use Case | STK Push? |
|------|---------|----------|-----------|
| **DEMO** | `MPESA_DEMO_MODE = true` | UI testing, any phone number | ❌ No |
| **SANDBOX** | `MPESA_DEMO_MODE = false`<br>`MPESA_ENVIRONMENT = 'sandbox'` | Real API testing | ✅ Yes (Test numbers) |
| **LIVE** | `MPESA_DEMO_MODE = false`<br>`MPESA_ENVIRONMENT = 'live'` | Production | ✅ Yes (Real money!) |

---

## 📋 Setup Checklist

```
1. ✅ Run database_updates.sql in phpMyAdmin
2. ✅ Create logs/ folder in project root
3. ✅ Replace checkout.php
4. ✅ Replace api/mpesa_payment.php
5. ✅ Create api/mpesa_callback.php
6. ✅ Create api/check_payment_status.php
7. ✅ Start ngrok: ngrok http 80
8. ✅ Update MPESA_CALLBACK_URL in config/mpesa_config.php
9. ✅ Test in DEMO mode first
10. ✅ Test in SANDBOX mode with real STK Push
```

---

## 🔧 Configuration (config/mpesa_config.php)

### Current Settings (Sandbox):
```php
define('MPESA_CONSUMER_KEY', 'qCKlq37DZ6...');
define('MPESA_CONSUMER_SECRET', '8Yda3CW7an...');
define('MPESA_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'bfb279f9aa...');
define('MPESA_CALLBACK_URL', 'https://YOUR-NGROK-URL.ngrok-free.app/Ecommerce_Page/api/mpesa_callback.php');
define('MPESA_ENVIRONMENT', 'sandbox');
define('MPESA_DEMO_MODE', true);  // Change to false for real API
```

---

## 🧪 Testing Commands

### Start Ngrok:
```bash
ngrok http 80
```

### View Callback Logs:
```bash
# Windows
type logs\mpesa_callbacks.log

# Mac/Linux
tail -f logs/mpesa_callbacks.log
```

### Test Callback Locally:
```
http://localhost/Ecommerce_Page/api/test_callback.php?order_id=1&success=1
```

---

## 📱 Phone Number Format

| Input | Converted To | Valid? |
|-------|--------------|--------|
| `0712345678` | `254712345678` | ✅ |
| `712345678` | `254712345678` | ✅ |
| `254712345678` | `254712345678` | ✅ |
| `+254712345678` | `254712345678` | ✅ |
| `07123` | ❌ Too short | ❌ |

---

## 🔍 Debugging Guide

### Issue: STK Push not received
```bash
1. Check phone number format
2. Verify it's a Safaricom number
3. Check logs: tail -f logs/mpesa_callbacks.log
4. Try different test number
```

### Issue: No callback received
```bash
1. Verify ngrok is running
2. Check callback URL in config
3. Test: curl https://YOUR-NGROK-URL/Ecommerce_Page/api/mpesa_callback.php
4. Check logs/mpesa_callbacks.log
```

### Issue: Payment stuck on "Waiting..."
```bash
1. Check if callback was received (logs)
2. Verify checkout_request_id in orders table
3. Check payment_status column
4. Try test_callback.php to simulate
```

---

## 🎯 Payment Flow

```
User clicks "Place Order"
    ↓
Order created (status: pending)
    ↓
STK Push sent to phone
    ↓
User enters M-PESA PIN
    ↓
Safaricom processes payment
    ↓
Callback sent to mpesa_callback.php
    ↓
Order status updated (completed/failed)
    ↓
User sees success message automatically
```

---

## 📊 Database Columns (orders table)

| Column | Type | Purpose |
|--------|------|---------|
| `checkout_request_id` | VARCHAR(100) | Links callback to order |
| `mpesa_receipt` | VARCHAR(50) | M-PESA transaction code |
| `payment_status` | VARCHAR(20) | pending/completed/failed |
| `payment_date` | DATETIME | When payment confirmed |
| `delivery_address` | TEXT | Customer's address |

---

## 🔐 Important Notes

⚠️ **Update ngrok URL** every time you restart ngrok
⚠️ **Check logs/** folder for debugging
⚠️ **Test in DEMO mode** before using real API
⚠️ **Backup database** before running SQL updates
⚠️ **Never commit** mpesa_config.php to GitHub

---

## 📞 Quick Support

- **Daraja Portal:** https://developer.safaricom.co.ke/
- **API Docs:** https://developer.safaricom.co.ke/docs
- **Check Logs:** `logs/mpesa_callbacks.log`
- **Test Tool:** `api/test_callback.php`

---

## ✅ Success Indicators

1. Order created in database ✅
2. STK Push received on phone ✅
3. Callback logged in logs/mpesa_callbacks.log ✅
4. Order status updated to "completed" ✅
5. User redirected to confirmation page ✅

---

## 🎉 You're Ready!

Start with **DEMO mode**, test the flow, then switch to **SANDBOX** for real STK Push testing!
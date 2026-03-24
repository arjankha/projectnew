# FonePay Webhook & Payment Verification Improvements

## Date: January 25, 2026

## Problem Identified

Two payment reconciliation issues were discovered:
1. **PRN: APT_577_1769234059** - Patient BMCTH-000173 (Chiteshwar Yadav) - Rs. 350
2. **PRN: APT_580_1769236841** - Patient BMCTH-000176 (Pramila Adhikari) - Rs. 350

**Issue:** Both transactions showed as "failed" in database but FonePay portal confirmed payment was received.

## Root Cause Analysis

### The Payment Flow Issue:

1. User scans QR code and system creates transaction with status='pending'
2. System polls FonePay QR Status Check API while waiting for payment
3. QR Status API returns `{"paymentStatus":"failed"}` when payment NOT YET completed
4. **BUG:** System immediately marks transaction as 'failed' in database
5. User completes payment on their phone AFTER system marked it failed
6. FonePay callback arrives but doesn't process because transaction already "failed"
7. Payment received but appointment remains cancelled

### Technical Details:

**FonePay Specification (v2.0):**
- **Callback Response:** PRN, PID, PS (true/false), RC (successful/failed/cancel), DV, UID, BC, INI, P_AMT, R_AMT
- **QR Status API:** Returns different format with "paymentStatus" field
- These are TWO DIFFERENT APIs with different response formats

**Problem Code Locations:**
1. `/includes/fonepay/FonePayAPI.php` - `updateTransactionStatus()` - Line 488
2. `/public/pages/fonepay-callback.php` - Line 348
3. `/public/pages/fonepay-verify.php` - Line 377

## Solutions Implemented

### 1. FonePay API Class - Prevent Premature "Failed" Status

**File:** `/includes/fonepay/FonePayAPI.php`

**Change:** Modified `updateTransactionStatus()` method to:
- NOT immediately mark as 'failed' from QR status check
- Keep status as 'pending' until callback confirms actual result
- Only mark as 'success' when definitively confirmed

```php
// OLD: Direct status update
$stmt->execute([$status, ...]);

// NEW: Smart status mapping
$db_status = $status;
if ($status === 'failed' || $status === 'pending' || $status === 'initiated') {
    $db_status = 'pending'; // Keep pending for callback verification
} elseif (in_array(strtolower($status), ['success', 'completed', 'paid', ...])) {
    $db_status = 'success';
}
$stmt->execute([$db_status, ...]);
```

### 2. Callback Handler - Better Status Differentiation

**File:** `/public/pages/fonepay-callback.php`

**Changes:**
- Differentiate between 'failed', 'cancelled', and 'pending' states
- Only mark as 'failed' when both PS=false AND RC='failed'
- Mark as 'cancelled' when RC='cancel' or RC='cancelled'  
- Otherwise keep as 'pending' for manual verification

```php
// NEW: Smart status determination
$final_status = 'pending';
if ($rc === 'cancelled' || $rc === 'cancel') {
    $final_status = 'cancelled';
} elseif ($rc === 'failed' && ($ps === 'false' || $ps === false)) {
    $final_status = 'failed';
}
```

### 3. Verify Page - Same Improvements

**File:** `/public/pages/fonepay-verify.php`

Applied same logic as callback handler for consistency.

### 4. Cron Verification - Check Failed Transactions

**File:** `/cron/verify_fonepay_payments.php`

**Changes:**
- Now checks both 'pending' AND 'failed' transactions
- Verifies 'failed' transactions from last 7 days (not just 24 hours)
- Can catch false failures and reconcile them

```php
// OLD: Only pending transactions
WHERE ft.status = 'pending' AND ft.created_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE)

// NEW: Also check failed transactions
WHERE (
    (ft.status = 'pending' AND ...)
    OR
    (ft.status = 'failed' AND ft.created_at > DATE_SUB(NOW(), INTERVAL 7 DAY))
)
```

### 5. Enhanced Logging

**File:** `/api/fonepay/webhook.php`

- Added detailed webhook logging to track all incoming requests
- Better error tracking for debugging
- Separate log file for webhooks: `/logs/fonepay_webhook.log`

## Testing Checklist

- [ ] Test normal payment flow (QR scan → pay → callback)
- [ ] Test abandoned payment (QR scan → close without paying)
- [ ] Test slow payment (pay after 2+ minutes)
- [ ] Test failed payment (insufficient funds)
- [ ] Test cancelled payment (user cancels)
- [ ] Verify cron job catches missed payments
- [ ] Check logs for proper status tracking

## Manual Reconciliation Needed

For the two affected transactions, admin should:

1. Verify payment in FonePay portal
2. Run SQL to fix:
```sql
-- Update transaction status
UPDATE fonepay_transactions 
SET status = 'success', 
    paid_amount = amount,
    payment_completed_at = NOW(),
    verified_at = NOW(),
    verification_source = 'manual_reconciliation'
WHERE transaction_id IN ('APT_577_1769234059', 'APT_580_1769236841');

-- Reactivate appointments  
UPDATE appointments 
SET status = 'confirmed',
    payment_status = 'paid',
    payment_method = 'online'
WHERE id IN (577, 580);

-- Update bills
UPDATE bills 
SET status = 'paid',
    payment_status = 'paid',
    paid_amount = total_amount,
    balance_amount = 0.00
WHERE appointment_id IN (577, 580);

-- Update slots
UPDATE appointment_slots 
SET status = 'booked'
WHERE appointment_id IN (577, 580);
```

3. Generate payment receipts
4. Send confirmation emails to patients

## Future Enhancements

1. Create admin reconciliation dashboard
2. Add payment reconciliation report
3. Implement retry mechanism for failed webhooks
4. Add alerting for status mismatches
5. Create manual payment verification tool

## References

- FonePay Technical Specification v2.0
- Original issue: Payment received but marked as failed
- Affected PRNs: APT_577_1769234059, APT_580_1769236841

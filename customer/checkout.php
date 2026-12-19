<?php
/*
 * Step 2 of booking: SIMULATED payment.
 * No real gateway is connected, so the page clearly says "demo payment".
 * Test values: any 16-digit card works, a card ending in 0000 or the
 * wallet number 03000000000 is declined (to test the failure path).
 */
require_once __DIR__ . "/../includes/functions.php";
require_once __DIR__ . "/../includes/booking.php";
require_role("customer");

$id = oid(is_post() ? post_str("id", 30) : get_str("id", 30));
$booking = $id ? db_find_one("bookings", ["_id" => $id, "userId" => current_user_id()]) : null;  // own bookings only
if (!$booking) {
    flash("error", "That booking was not found.");
    redirect("customer/bookings.php");
}
if ($booking["status"] === "confirmed") redirect("customer/ticket.php?id=" . sid($booking));
if ($booking["status"] === "cancelled") {
    flash("error", "This booking was cancelled.");
    redirect("customer/bookings.php");
}
$event = db_find_one("events", ["_id" => oid($booking["eventId"])]);

$errors = [];
$method = post_str("method", 10) ?: "card";

if (is_post()) {
    verify_csrf();
    $declined = false;
    $last4 = null;
    $provider = null;

    if ((float)$booking["totalAmount"] > 0) {
        if ($method === "card") {
            $cardName = post_str("card_name", 80);
            $number = preg_replace('/\D/', "", post_str("card_number", 30));
            $expiry = post_str("expiry", 5);
            $cvv = post_str("cvv", 4);
            if (mb_strlen($cardName) < 3) $errors[] = "Enter the name printed on the card.";
            if (strlen($number) !== 16) $errors[] = "Card number must be 16 digits.";
            if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $m)) {
                $errors[] = "Enter the expiry date as MM/YY.";
            } elseif (mktime(23, 59, 59, (int)$m[1] + 1, 0, 2000 + (int)$m[2]) < time()) {
                $errors[] = "This card has expired.";
            }
            if (!preg_match('/^\d{3}$/', $cvv)) $errors[] = "CVV must be 3 digits.";
            $last4 = substr($number, -4);               // only the last 4 digits are ever stored
            $declined = $last4 === "0000";
        } elseif ($method === "wallet") {
            $provider = post_str("provider", 20);
            $wallet = post_str("wallet_number", 11);
            if (!in_array($provider, ["JazzCash", "Easypaisa"], true)) $errors[] = "Choose JazzCash or Easypaisa.";
            if (!valid_phone($wallet)) $errors[] = "Wallet number must be 11 digits starting with 03.";
            $declined = $wallet === "03000000000";
        } else {
            $errors[] = "Choose a payment method.";
        }
    }

    if (!$errors) {
        $payment = [
            "tenantId" => $booking["tenantId"], "bookingId" => sid($booking), "bookingReference" => $booking["reference"],
            "userId" => current_user_id(), "eventTitle" => $booking["eventTitle"], "amount" => (float)$booking["totalAmount"],
            "method" => (float)$booking["totalAmount"] > 0 ? $method : "free", "walletProvider" => $provider, "cardLast4" => $last4,
            "transactionRef" => "DEMO-" . strtoupper(bin2hex(random_bytes(5))), "isSimulated" => true,
        ];
        if ($declined) {
            $payment["status"] = "failed";
            db_insert("payments", $payment);
            log_activity("payment_failed", "Demo payment declined for " . $booking["reference"], $booking["tenantId"]);
            $errors[] = "Payment declined (demo). Your booking is saved as pending; try another card or wallet.";
        } else {
            $seatError = confirm_booking($booking);
            if ($seatError) {
                $errors[] = $seatError;
            } else {
                $payment["status"] = "success";
                db_insert("payments", $payment);
                flash("success", "Payment successful. Your tickets are confirmed.");
                redirect("customer/ticket.php?id=" . sid($booking));
            }
        }
    }
}

$page_title = "Payment";
$active = "bookings";
include __DIR__ . "/../includes/dash-header.php";
?>
<div class="grid-2">
    <div class="card">
        <h2>Pay for your tickets</h2>
        <p class="demo-note" style="margin:12px 0 18px"><b>Demo payment.</b> No real money is charged and no card details are stored, only the last 4 digits.</p>
        <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

        <form method="post" id="paymentForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= sid($booking) ?>">
            <?php if ((float)$booking["totalAmount"] > 0): ?>
                <div class="field-row" role="radiogroup" aria-label="Payment method" style="margin-bottom:16px">
                    <label class="check card" style="padding:14px;margin:0"><input type="radio" name="method" value="card" <?= $method === "card" ? "checked" : "" ?>> Debit or credit card</label>
                    <label class="check card" style="padding:14px;margin:0"><input type="radio" name="method" value="wallet" <?= $method === "wallet" ? "checked" : "" ?>> Mobile wallet</label>
                </div>
                <div id="cardFields" class="<?= $method === "wallet" ? "sr-only" : "" ?>">
                    <div class="field"><label for="card_name">Name on card</label><input id="card_name" name="card_name" autocomplete="cc-name"></div>
                    <div class="field"><label for="card_number">Card number</label><input id="card_number" name="card_number" inputmode="numeric" autocomplete="off" placeholder="4111 1111 1111 1111" maxlength="19"></div>
                    <div class="field-row">
                        <div class="field"><label for="expiry">Expiry (MM/YY)</label><input id="expiry" name="expiry" placeholder="12/29" maxlength="5" autocomplete="off"></div>
                        <div class="field"><label for="cvv">CVV</label><input id="cvv" name="cvv" type="password" inputmode="numeric" maxlength="3" autocomplete="off"></div>
                    </div>
                </div>
                <div id="walletFields" class="<?= $method === "wallet" ? "" : "sr-only" ?>">
                    <div class="field-row">
                        <div class="field"><label for="provider">Wallet</label><select id="provider" name="provider"><option value="">Choose</option><option>JazzCash</option><option>Easypaisa</option></select></div>
                        <div class="field"><label for="wallet_number">Wallet number</label><input id="wallet_number" name="wallet_number" inputmode="numeric" maxlength="11" placeholder="03001234567"></div>
                    </div>
                </div>
                <button class="btn" type="submit">Pay <?= money($booking["totalAmount"]) ?></button>
            <?php else: ?>
                <p>This event is free. Confirm to reserve your seats.</p>
                <button class="btn" type="submit">Confirm free booking</button>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?= url("customer/bookings.php") ?>">Pay later</a>
        </form>
        <p class="hint" style="margin-top:14px">Test a declined payment with a card ending in 0000 or wallet number 03000000000.</p>
    </div>
    <div class="card">
        <h3>Order summary</h3>
        <?php if ($event): ?><img src="<?= e(img_url($event["image"])) ?>" alt="" style="border-radius:12px;margin:14px 0;aspect-ratio:16/9;object-fit:cover;width:100%"><?php endif; ?>
        <dl class="kv">
            <dt>Event</dt><dd><?= e($booking["eventTitle"]) ?></dd>
            <dt>Date</dt><dd><?= nice_date($booking["eventDate"]) ?><?= $event ? ", " . nice_time($event["startTime"]) : "" ?></dd>
            <dt>Tickets</dt><dd><?= (int)$booking["quantity"] ?> &times; <?= money($booking["unitPrice"]) ?></dd>
            <dt>Name on tickets</dt><dd><?= e($booking["attendeeName"]) ?></dd>
            <dt>Reference</dt><dd><?= e($booking["reference"]) ?></dd>
        </dl>
        <div class="total-row"><span>Total</span><span><?= money($booking["totalAmount"]) ?></span></div>
        <p class="hint">Seats are reserved the moment payment succeeds.</p>
    </div>
</div>
<?php include __DIR__ . "/../includes/dash-footer.php"; ?>

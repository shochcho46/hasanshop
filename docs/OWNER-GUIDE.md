# HasanShop owner guide

This guide is for the shop owner and staff. It covers daily work in the admin panel, with no technical knowledge needed.

**Sign in:** open `your-site/admin/login` and enter your email (or mobile) and password. The menu on the left has: Dashboard, Orders, Products, Categories, Inventory, Customers, Courier, Payments, Expenses, Reports, Settings, Users & Permissions. You only see the parts your role allows.

> First time? Change the default password: **Users & Permissions → Admins → Edit**.

---

## 1. Adding a product

1. Go to **Products → New product**.
2. Fill in:
   - **Product name**: what customers see, e.g. "Eid Cotton Panjabi".
   - **Category**: pick one. Create categories first in **Categories** if needed.
   - **Main image**: the first picture customers see. Use jpg, png or webp, up to 4 MB. Add more pictures under **Add gallery images**.
   - **Short description** (one or two lines) and **Full description** (optional).
   - **Regular price**: the normal price, e.g. 1000.
   - **Selling price**: what the customer pays, e.g. 800. It can be the same as the regular price, but never higher.
   - **Cost price (private)**: what the product costs you, e.g. 500. Customers never see this. It is used to calculate your profit.
   - **Quantity in stock**: how many you have. Leave **Track stock for this product** ticked unless the item is made to order.
3. Tick **Active (visible in the shop)** and press **Save**.

The shop works out the discount for you. Regular 1000 and selling 800 shows "−20%" and "You save ৳200". When both prices are the same, no discount badge appears.

**Other product jobs**
- **Hide a product** without deleting it: untick **Active**.
- **Change stock** after a delivery from your supplier: **Inventory → Adjust**, enter +10 (or −2 for damaged items) and a reason. Every change is kept in the stock history.
- **Low stock**: products at or below their **Low stock alert at** number show a warning on the Dashboard and in Inventory.
- **Deleting** a product keeps it in old orders and reports. It just disappears from the shop.

---

## 2. Processing an order

New orders appear in **Orders** with the status **Pending**. The Dashboard also lists pending orders under "Needs attention".

An order moves through these steps:

**Pending → Confirmed → Shipped → Delivered**

### Step 1: Confirm (and set the delivery fee)
1. Open the order. Check the items and the customer's name, mobile and address. Call the customer if needed.
2. Press **Confirm order**.
3. The delivery fee from your settings is filled in. **Change it if needed**, for example 120 for a far area. The new grand total is shown before you save.
4. Add a note if you like, e.g. "Outside Dhaka", then press **Confirm order**.

The old fee, the new fee and who changed it are saved in the order's **Timeline**. While the order is still confirmed (not shipped), you can fix the fee with **Edit delivery fee**.

### Step 2: Send to Steadfast
1. On the confirmed order, press **Send to Steadfast**.
2. Check the recipient name, mobile, address and **COD amount** (the money the rider collects). Add a note for the courier if needed.
3. Tick **Mark the order as shipped after booking** if the parcel leaves today.
4. Press send. The **Consignment id** and **Tracking code** appear on the order, and the customer's tracking page shows the Steadfast link.

Things to know:
- Pressing the button twice never books two parcels.
- If Steadfast is down, the order shows the error and a **Retry booking** button. You can also type the consignment in by hand with **Save consignment**.
- Booking a parcel does **not** mark the order delivered.

### Step 3: Ship
If you did not tick "mark as shipped" while booking, press **Mark shipped** when the parcel is handed to the rider.

### Step 4: Delivered
Steadfast tells the shop automatically when the parcel is delivered (every 30 minutes, or straight away through the webhook). You can also press **Mark delivered** yourself.

### Step 5: Record the cash
**Delivered does not mean paid.** Money is only counted as collected when you record it:
- While marking delivered, tick **Cash collected? Record the payment now** and enter the amount and date, or
- later, open the order and press **Record payment** (for example when Steadfast pays you).

You can record part of the amount. The order then shows **Partially paid** and the amount still **Outstanding**. **Payments** lists everything that has been collected.

Online (SSLCommerz) orders are marked **Paid** automatically, and only after SSLCommerz confirms the payment to the server.

**Print:** the **Invoice** and **Packing slip** buttons on the order open printable pages. The packing slip has no prices.

---

## 3. Handling cancels and returns

### Cancel (Pending or Confirmed orders only)
Press **Cancel order** and give a reason. The items go **back into stock automatically**, exactly once. A cancelled order is not counted as a sale. Shipped orders cannot be cancelled; use a return instead.

### Return (Shipped or Delivered orders)
Press **Return** and give a reason. You choose whether the items go back into stock:
- Tick **restock items** only if the products came back undamaged and can be sold again.
- Leave it unticked for damaged or lost parcels.

A returned order is taken out of your revenue and profit. If the order was delivered in one month and returned in a later month, the later month's report shows a minus amount for it. If you had recorded cash for it, refund it in **Payments** so "collected" stays correct.

---

## 4. Recording expenses

Go to **Expenses → New expense** and enter:
- **Category**: Packaging, Marketing, Office, Courier or Other. You can add your own.
- **Title** (e.g. "Steadfast charges, week 2"), **Amount**, **Date**, and optionally a note and a receipt (pdf, jpg, png or webp).

**Courier charges:** record what Steadfast deducts as an expense in the **Courier** category. This is the only place delivery costs are counted, so they are never counted twice.

---

## 5. Reading the profit report

Open **Reports**. Pick **Today**, **This week**, **This month**, **This year** or **Custom** dates. The tabs are: Profit & loss, Sales by period, By product, By category, Payment collection, Outstanding, Delivery expense, Order status and Expenses. Each tab has a **CSV export** button that opens in Excel.

The numbers mean:

| Name | In plain words |
|---|---|
| **Total sales** | The value of all orders placed in the period, except cancelled ones. This is what customers ordered, **not** money in your hand. |
| **Product revenue** | Money from products in orders **delivered** in the period, after discounts. Returned orders are taken out. |
| **Product cost** | What those delivered products cost you (the cost price at the time of the order). |
| **Gross profit** | Product revenue − product cost. |
| **Delivery income** | Delivery fees charged on delivered orders that were not returned. |
| **Delivery expense** | Your expenses in the Courier category (what you paid the courier). |
| **Other expenses** | All your other expenses (packaging, marketing, office...). |
| **Net profit** | Gross profit + delivery income − delivery expense − other expenses. **This is your real profit.** |
| **Collected** | Cash and online payments actually received in the period, minus refunds. |
| **Outstanding COD** | Delivered cash-on-delivery orders whose money you have not recorded yet. Chase these with the courier. |
| **Discounts** | How much you gave away in discounts on delivered orders. |

**Example:** you sell 2 Panjabis at ৳800 (cost ৳500 each), charge ৳120 delivery, pay Steadfast ৳100 and spend ৳50 on boxes.
Revenue ৳1,600 − cost ৳1,000 = gross profit ৳600. Net profit = 600 + 120 − 100 − 50 = **৳570**.

Changing a product's price or cost later never changes old orders or old reports. Each order keeps the prices from the day it was placed.

The **Dashboard** shows the same figures for Today, 7 days, This month or This year, plus charts and a "Needs attention" list.

---

## 6. Changing settings

Go to **Settings**. Each page saves on its own.

| Page | What it controls |
|---|---|
| **General** | Shop name, logo, favicon, phone, email, address, social links, home page headline, hero picture and announcement bar text. **Site status → Maintenance** closes the shop to customers while you work; admins can still see it. |
| **Checkout** | Guest checkout on/off, customer registration on/off, **Cash on delivery** on/off, **Online payment** on/off. |
| **Delivery** | Default delivery fee. Optional inside/outside Dhaka fees (turn on "location based"), free delivery above an amount, and delivery instructions shown on product pages. |
| **Payment** | SSLCommerz store ID and password, and sandbox (test) or live mode. |
| **Courier** | Steadfast on/off, API key, secret key, pickup details and webhook token. Use **Test connection** to check the keys. |
| **Inventory** | Stock tracking on/off for the whole shop, and the default low-stock alert number. |
| **Notification** | Order confirmation SMS, status SMS, and the "new order" email to you. |
| **Pages** | The text of the About, Privacy, Terms and Return policy pages. |

Things to know:
- **Settings only affect new orders.** Changing the delivery fee never changes orders already placed.
- Saved passwords and keys are hidden ("•••• saved"). Leave the box empty to keep the saved one, or type a new one to replace it.
- The checkout only shows payment methods that are switched on **and** set up. If online payment is on but SSLCommerz has no keys, customers simply do not see it.

**Staff accounts:** **Users & Permissions → Admins** adds staff. Give them the **Manager** role, or make a role with only the permissions they need (for example a packer who can only see and update orders). Staff who cannot open the Dashboard land on the first page they are allowed to use.

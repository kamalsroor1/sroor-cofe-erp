# Purchases, suppliers and reordering

Record the goods you buy, and keep supplier accounts.

## 1. Record a purchase invoice
@screen purchases.create | Purchase & Supply Invoices
- First choose the receiving branch at the top of the screen: the goods go into the selected branch.
- In **Purchase & Supply Invoices** press **New Purchase Invoice**.
- Choose the supplier, and add the items, quantities and purchase prices.
- Enter **Cash Paid to Supplier**. The rest goes on the supplier's account.
- After saving, the stock, the average cost and the supplier's account are updated.

## 2. Smart reorder: what to buy and how much
@screen purchases.smart_reorder | Purchasing Assistant & Reorder
- **Purchasing Assistant & Reorder** ranks items by how fast they sell and how many days the stock will last.
- Tick the items and press **Create Batch PO**.
- A filled-in purchase invoice opens: choose the supplier and check quantities and prices before saving.

## 3. Cancel a purchase invoice
@screen purchases.index | Purchase & Supply Invoices
- In **Purchase & Supply Invoices** press **Cancel Invoice & Reverse Stock** next to the invoice and confirm.
- It is not possible if the goods were sold or the invoice has returns.
- Money already paid stays as your credit with the supplier; it does not go back to the treasury.

## 4. Add a supplier
@screen suppliers.index | Suppliers & Companies
- In **Suppliers & Companies** press **Add Supplier**.
- Only the **Supplier Name** is required. You can add the phone, address and opening balance.
- Press **Save supplier**.

## 5. Pay a supplier
@screen suppliers.index | Suppliers & Companies
- In **Suppliers & Companies** press **Pay Supplier** next to the supplier.
- Enter the amount, the method and the date, then press **Confirm Payment**.
- The supplier's account is updated at once.

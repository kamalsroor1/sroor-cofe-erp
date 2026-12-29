# Returns

Take goods back from a customer, from the returns screen or from the till.

## 1. Record a sales return
@screen returns.create | New return
- From **Returns Register** open the **New return** screen.
- Search by the original invoice number and set the returned quantity of each item. It cannot be more than what is left on the invoice.
- Choose the **Refund method**: **Cash refund (from the drawer)** or **Credit to customer balance**.
- Press **Confirm & Save Return**. The goods go back to the branch stock.

## 2. Quick return from the till
@screen pos.index | Quick POS
- In the POS press **Recent sales** (F8).
- Next to the invoice press **Return**, set the quantities, then **Confirm return**.

## 3. Return without an invoice
@screen returns.create | New return
- A return normally belongs to its invoice.
- Only users with the permission for it see **Return without a source document** on the **New return** screen.

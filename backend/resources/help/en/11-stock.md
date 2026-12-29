# Stock: counting, adjusting and transferring

Count your goods, correct a balance and move stock between branches.

## 1. Stocktake (stock count)
@screen stock_counts.index | Stocktake
- In **Stocktake** press **New stocktake**. Leave **All categories** for a full count and press **Start counting**.
- Scan barcodes (each scan adds one) or type the **Counted qty**. Press **Save draft** to continue later.
- Check the **Variance report**, then press **Post differences** to correct the stock.
- Posting cannot be undone. Items you did not count keep their stock unless you choose to set them to zero.

## 2. Adjust one item's stock or record waste
@screen items.index | Items & Prices
- In **Items & Prices** press **Stock Adjustment** next to the item.
- Choose the **Movement Type** (in, out, waste or inflow), and enter the quantity and the reason.
- Press **Confirm Stock Adjustment**. The stock changes at once.
- With more than one branch, choose the **Store / Branch** first. The open branch is already selected, and only your own branches are listed.

## 3. Transfer stock between branches
@screen stock_transfers.create | Stock Transfers
- In **Stock Transfers** press **New Stock Transfer Order**.
- Choose **From Store / Branch** and **To Store / Branch**, and add the items and quantities.
- Press the button that executes the transfer. Both branches change at once; there is no receiving step.
- Transfers are not part of the free plan.

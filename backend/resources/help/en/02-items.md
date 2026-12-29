# Items, prices, barcodes and import

Everything about items: adding, pricing, labels and importing from Excel.

## 1. Add an item category
@screen categories.index | Item Categories
- In **Item Categories** press **Add New Category**.
- Categories help the cashier find an item faster.

## 2. Add a new item
@screen items.index | Items & Prices
- In **Items & Prices** press the button to add a new item.
- Fill in the item name and its code or barcode, and choose the **Category / Section** and the unit.
- Enter **Last purchase price** and **Selling Price**. The **Wholesale price** is optional; 0 means same as retail.
- Enter the **Reorder Point (Safety Level)** so the item shows as low when its stock drops.
- If the item is sold by weight, turn on **Sold by weight**.

## 3. Change an item's selling price
@screen items.index | Items & Prices
- In **Items & Prices** press **Edit** next to the item.
- Change the **Selling Price** or the **Wholesale price**, then press **Save**.
- There is no bulk price change: each item is edited on its own.

## 4. Print barcode and price labels
@screen items.index | Items & Prices
- In **Items & Prices** tick the items and press **Print labels**.
- Choose the **Label size**, the **Barcode type** and the **Copies per item**.
- Press **Continue to print**, then **Print**. Use a paper size equal to the label, with no margins.

## 5. Import items from Excel
@screen imports.index | Data import
- In **Data import** choose **Items** and press **Continue**.
- Press **Download template** and fill it in. Required columns: item name, unit and selling price.
- Upload the file (xlsx or csv), review the rows, then confirm the import.
- Items that already exist are skipped; the import does not change their prices.
- Opening stock goes to the selected branch.

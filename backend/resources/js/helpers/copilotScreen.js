/** Pages that show one record, and what kind of record it is. */
const RECORDS = {
    'customers.statement': 'customer',
    'suppliers.statement': 'supplier',
    'items.movements': 'item',
    'invoices.show': 'invoice',
    'stock_counts.show': 'stock_count',
};

/**
 * What the assistant is told about the open page: a code and the record's id, never its content
 * (it reads the record itself with the user's own permissions).
 */
export function copilotScreen(route) {
    const name = String(route?.name || '').replace(/[^a-z]+/g, '_');
    if (!/^[a-z_]{1,40}$/.test(name)) return null;
    const type = RECORDS[route.name];
    const id = Number(route.params?.id);
    return type && Number.isSafeInteger(id) && id > 0 ? { name, record: { type, id } } : { name };
}

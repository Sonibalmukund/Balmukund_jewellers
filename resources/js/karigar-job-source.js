const karigarJobForm = document.querySelector('form[action*="karigar-jobs"]');

if (karigarJobForm && document.getElementById('linkedOrderSelect')) {
    const data = window.karigarJobSourceData || { orders: [] };
    const customerSelector = document.getElementById('jobOrderCustomerSelector');
    const customerId = customerSelector.querySelector('[data-entity-id]');
    const orderSelect = document.getElementById('linkedOrderSelect');
    const repairSelect = document.getElementById('linkedRepairSelect');
    const itemName = document.getElementById('job_item_name');
    const workDescription = document.getElementById('work_description');
    const expectedReturn = karigarJobForm.elements.expected_return_date;
    const metal = document.getElementById('jobMetal');
    const purity = document.getElementById('jobPurity');

    const applyOrder = () => {
        const order = data.orders.find((candidate) => String(candidate.id) === orderSelect.value);
        if (!order) return;
        itemName.value = order.item_name || '';
        if (!workDescription.value.trim()) workDescription.value = [order.description, order.instructions].filter(Boolean).join(' — ');
        if (!expectedReturn.value && order.promised_date) expectedReturn.value = order.promised_date;
        if (order.metal_type) metal.value = order.metal_type;
        purity.value = order.metal_type === 'silver' ? '' : (order.purity || purity.value);
        repairSelect.value = '';
        itemName.dispatchEvent(new Event('input', { bubbles: true }));
        metal.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const populateOrders = (selectedOrder = '') => {
        const orders = data.orders.filter((order) => String(order.customer_id) === String(customerId.value));
        orderSelect.replaceChildren();
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = orders.length ? (orders.length === 1 ? 'One active order found' : `Select from ${orders.length} active orders`) : 'No active orders for this customer';
        orderSelect.append(placeholder);
        orders.forEach((order) => {
            const option = document.createElement('option');
            option.value = order.id;
            option.textContent = `${order.order_number} · ${order.item_name}`;
            orderSelect.append(option);
        });
        orderSelect.disabled = orders.length === 0;
        const chosen = selectedOrder || (orders.length === 1 ? String(orders[0].id) : '');
        orderSelect.value = chosen;
        if (chosen) applyOrder();
    };

    customerSelector.addEventListener('entity:selected', () => populateOrders());
    customerSelector.addEventListener('entity:cleared', () => populateOrders());
    orderSelect.addEventListener('change', applyOrder);
    repairSelect.addEventListener('change', () => {
        const option = repairSelect.selectedOptions[0];
        if (!repairSelect.value) return;
        orderSelect.value = '';
        itemName.value = option.dataset.itemName || '';
        if (!workDescription.value.trim()) workDescription.value = option.dataset.description || '';
    });
    populateOrders(orderSelect.dataset.selectedOrder || '');
}

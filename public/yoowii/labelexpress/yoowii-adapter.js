/* The supplier form supplies presentation; all prices and cart quotes come from Yoowii. */
(() => {
    'use strict';
    const root = document.querySelector('[data-label-express]');
    const quoteForm = document.querySelector('[data-label-quote-form]');
    if (!root || !quoteForm) return;
    const calculator = root.querySelector('#product-calculator');
    const message = root.querySelector('[data-label-message]');
    const quote = root.querySelector('[data-label-quote]');
    const offers = root.querySelector('[data-label-offers]');
    const cart = root.querySelector('[data-label-cart]');
    const context = root.dataset.labelContext || '';
    const materials = new Set(['CL_PPKS', 'CL_PPKM', 'CL_PPBKS', 'CL_PPBKM', 'CL_PPTKS']);
    const selected = (name) => calculator.querySelector(`input[name="${name}"]:checked`)?.value || '';
    const textOf = (name) => {
        const input = calculator.querySelector(`input[name="${name}"]:checked`);
        return input?.id ? calculator.querySelector(`label[for="${input.id}"]`)?.textContent.trim() || input.value : '';
    };
    const value = (id) => calculator.querySelector(`#${id}`).value;
    const clear = () => { quote.replaceChildren(); offers.replaceChildren(); cart.replaceChildren(); };
    let sequence = 0;
    let pending = null;
    let timer = null;
    const summary = () => {
        const material = calculator.querySelector('#material_type');
        const width = value('width'); const height = value('height'); const quantity = value('cost');
        const dimensionsValid = /^\d+$/.test(width) && /^\d+$/.test(height) && Number(width) >= 20 && Number(height) >= 20 && Number(width) <= 1000 && Number(height) <= 1000 && Math.min(Number(width), Number(height)) <= 320;
        const quantityValid = /^\d+$/.test(quantity) && Number(quantity) >= 500 && Number(quantity) <= 1000000;
        const items = [
            ['dimensions', 'Dimensions', width && height ? `${width} × ${height} mm` : '', dimensionsValid],
            ['quantity', 'Quantité', quantity ? `${quantity} exemplaires` : '', quantityValid],
            ['material', 'Matériau', material.selectedOptions[0]?.textContent.trim() || '', !!material.value],
            ['printing', 'Impression', textOf('type_of_printing'), !!selected('type_of_printing')],
            ['shape', 'Forme', textOf('shape'), !!selected('shape')],
            ['corner', 'Coins', selected('shape') === 'CL_KWADRAT_PROSTOKAT' ? textOf('corner_type') : 'Sans objet', selected('shape') !== 'CL_KWADRAT_PROSTOKAT' || !!selected('corner_type')],
            ['file', 'Fichier', '1 motif', true], ['application', 'Application', 'Manuelle', true], ['package', 'Emballage', 'En bobine', true],
        ];
        document.dispatchEvent(new CustomEvent('yoowii:configuration-update', { detail: { context, steps: items.map(([code, label, value, complete]) => ({ code, label, value, complete, required: true })) } }));
    };
    labelCalculator.prototype.calculate = function () {};
    labelCalculator.prototype.resetPrice = function () {};
    labelCalculator.prototype.setMinQuantityPlaceholder = function () {
        const input = this.container.querySelector('#cost');
        input.min = '500'; input.placeholder = 'min. 500';
    };
    labelCalculator.prototype.addShapeEvent = function () {
        this.container.querySelectorAll('input[name="shape"]').forEach((input) => input.addEventListener('change', () => this.changeShape(input.value)));
    };
    labelCalculator.prototype.addEvents = function () {
        this.setCurrentType('podstawowy');
        this.materialType.addEventListener('change', () => { this.calculator24h.check24h(); this.setMinQuantityPlaceholder(); this.definePrintingType(); });
    };
    const disableUnsupported = () => {
        calculator.querySelectorAll('.type-tab:not(#type-primary)').forEach((tab) => { tab.setAttribute('aria-disabled', 'true'); tab.title = 'Disponible prochainement'; });
        calculator.querySelectorAll('#file-quantity-2, #file-quantity-more, #application-method-auto, #carton').forEach((input) => { input.disabled = true; input.title = 'Disponible prochainement'; });
        calculator.querySelectorAll('#material_type option').forEach((option) => { if (option.value && !materials.has(option.value)) option.disabled = true; });
    };
    const configuration = () => {
        const width = value('width'); const height = value('height'); const quantity = value('cost');
        const material = value('material_type'); const shape = selected('shape');
        const corner = shape === 'CL_KWADRAT_PROSTOKAT' ? selected('corner_type') : '';
        if (!/^\d+$/.test(width) || !/^\d+$/.test(height) || !/^\d+$/.test(quantity) || Number(width) < 20 || Number(height) < 20 || Number(width) > 1000 || Number(height) > 1000 || Math.min(Number(width), Number(height)) > 320 || Number(quantity) < 500 || Number(quantity) > 1000000) return null;
        if (!materials.has(material) || selected('file_quantity') !== 'one' || selected('application_method') !== 'manual' || selected('package') !== 'thimble' || selected('treatment') !== 'lack' || selected('perforation') !== 'no' || (shape === 'CL_KWADRAT_PROSTOKAT' && !corner)) return null;
        return { width, height, quantity, material, printing_type: selected('type_of_printing'), shape, corner };
    };
    const showOffers = (rows, selectedQuantity) => {
        offers.replaceChildren();
        if (!Array.isArray(rows) || !rows.length) return;
        const title = document.createElement('h3'); title.textContent = 'Tarifs avantageux par quantité :';
        const table = document.createElement('table');
        const head = document.createElement('thead'); const heading = document.createElement('tr');
        ['Quantité', 'Prix HT', 'Prix/pc. HT'].forEach((name) => { const th = document.createElement('th'); th.scope = 'col'; th.textContent = name; heading.append(th); });
        head.append(heading); table.append(head);
        const body = document.createElement('tbody');
        for (const row of rows) {
            if (!Number.isSafeInteger(row.quantity) || row.quantity <= 0 || !Number.isSafeInteger(row.total) || row.total <= 0) continue;
            const tr = document.createElement('tr'); const qty = document.createElement('td');
            if (row.quantity === selectedQuantity) { qty.textContent = String(row.quantity); tr.setAttribute('aria-current', 'true'); }
            else { const pick = document.createElement('button'); pick.type = 'button'; pick.dataset.quantity = String(row.quantity); pick.textContent = String(row.quantity); qty.append(pick); }
            const total = document.createElement('td'); total.textContent = `${(row.total / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} €`;
            const unit = document.createElement('td'); unit.textContent = `${(row.total / 100 / row.quantity).toLocaleString('fr-FR', { minimumFractionDigits: 4, maximumFractionDigits: 4 })} €`;
            tr.append(qty, total, unit); body.append(tr);
        }
        table.append(body); offers.append(title, table);
    };
    const calculate = async (version, values) => {
        for (const [name, fieldValue] of Object.entries(values)) {
            const input = quoteForm.querySelector(`[name$="[${name}]"]`);
            if (!input) { message.textContent = 'Le formulaire de devis est indisponible.'; return; }
            input.value = fieldValue;
            if (input.value !== fieldValue) { message.textContent = 'Cette option ne peut pas encore être tarifée.'; return; }
        }
        pending = new AbortController();
        try {
            const response = await fetch(quoteForm.action, { method: 'POST', body: new FormData(quoteForm), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, signal: pending.signal });
            const data = await response.json();
            if (version !== sequence) return;
            if (!response.ok || typeof data.quote_html !== 'string' || data.selected_quantity !== Number(values.quantity)) throw new Error(data.error || 'Le prix ne peut pas être calculé pour le moment.');
            quote.innerHTML = data.quote_html;
            const cartForm = quote.querySelector('.yoowii-print-quote > form');
            if (!cartForm) throw new Error('Le devis ne peut pas être ajouté au panier.');
            const title = document.createElement('h3');
            title.textContent = 'Prix étiquette';
            quote.prepend(title);
            cart.replaceChildren(cartForm);
            showOffers(data.offers, data.selected_quantity);
            message.textContent = '';
        } catch (error) {
            if (version !== sequence || error.name === 'AbortError') return;
            clear(); message.textContent = error.message || 'Le prix ne peut pas être calculé pour le moment.';
        }
    };
    const changed = () => {
        ++sequence; if (pending) pending.abort(); clearTimeout(timer); clear(); disableUnsupported(); summary();
        const values = configuration();
        if (!values) { message.textContent = 'Complétez les dimensions et la quantité (minimum 500 étiquettes).'; return; }
        message.textContent = 'Calcul du prix en cours…';
        const version = sequence;
        timer = setTimeout(() => calculate(version, values), 500);
    };
    try { new labelCalculator('product-calculator'); new labelFileList('product-calculator'); disableUnsupported(); }
    catch (error) { message.textContent = 'Le configurateur ne peut pas être chargé. Veuillez réessayer.'; return; }
    calculator.addEventListener('input', changed);
    calculator.addEventListener('change', changed);
    offers.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-quantity]');
        if (!button) return;
        calculator.querySelector('#cost').value = button.dataset.quantity;
        changed();
    });
    document.addEventListener('yoowii:configuration-edit', (event) => {
        if (event.detail?.context !== context) return;
        const ids = { dimensions: 'width', quantity: 'cost', material: 'material_type', printing: 'printcmyk', shape: 'kwadrat_prostokat', corner: 'corner_rounded' };
        calculator.querySelector(`#${ids[event.detail.code] || 'width'}`)?.focus();
    });
    document.addEventListener('yoowii:configuration-reset', (event) => {
        if (event.detail?.context !== context) return;
        ['width', 'height', 'cost'].forEach((id) => { calculator.querySelector(`#${id}`).value = ''; });
        calculator.querySelector('#material_type').value = 'CL_PPKS';
        ['printcmyk', 'kwadrat_prostokat', 'corner_rounded'].forEach((id) => { calculator.querySelector(`#${id}`).checked = true; });
        calculator.querySelector('#material_type').dispatchEvent(new Event('change', { bubbles: true }));
        calculator.querySelector('#kwadrat_prostokat').dispatchEvent(new Event('change', { bubbles: true }));
        changed();
    });
    calculator.querySelectorAll('.type-tab:not(#type-primary)').forEach((tab) => tab.addEventListener('click', () => { message.textContent = 'Ce type de calculateur sera disponible prochainement.'; }));
    calculator.querySelector('#material_info_link')?.addEventListener('click', (event) => { event.preventDefault(); message.textContent = 'Les matériaux proposés sont affichés dans la liste.'; });
    window.addEventListener('load', summary, { once: true });
    changed();
})();

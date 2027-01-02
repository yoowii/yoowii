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
    const materials = new Set(Object.values(calculatorMaterialList).flatMap(groups => groups.flatMap(group => group.list.map(item => item.key))));
    let mode = 'basic';
    const selected = (name) => calculator.querySelector(`input[name="${name}"]:checked`)?.value || '';
    const textOf = (name) => {
        const input = calculator.querySelector(`input[name="${name}"]:checked`);
        return input?.id ? calculator.querySelector(`label[for="${input.id}"]`)?.textContent.trim() || input.value : '';
    };
    const value = (id) => calculator.querySelector(`#${id}`).value;
    const designCount = () => selected('file_quantity') === 'one' ? 1 : selected('file_quantity') === 'two' ? 2 : Number(value('theme-count'));
    const designItems = () => {
        if (designCount() === 1) return '';
        const items = Array.from(calculator.querySelectorAll('#file-list .file-item')).map(item => {
            const name = item.querySelector('input[name^=filename]')?.value || '';
            const raw = item.querySelector('input[name^=count]')?.value.trim() || '';
            return { name, quantity: /^\d+$/.test(raw) && Number.isSafeInteger(Number(raw)) ? Number(raw) : null };
        });
        const total = Number(value('cost'));
        // An invalid allocation can still receive a price preview, never a cart token.
        if (items.some(item => item.quantity === null || item.quantity < 1 || item.quantity > total) || items.reduce((sum, item) => sum + item.quantity, 0) > total) {
            items.forEach(item => { item.quantity = null; });
        }
        return JSON.stringify(items);
    };
    const updateSheetDetails = (details = null) => {
        const labels = Number.isSafeInteger(details?.labels_per_sheet) && details.labels_per_sheet > 0 ? details.labels_per_sheet : null;
        const sheets = Number.isSafeInteger(details?.sheet_count) && details.sheet_count > 0 ? details.sheet_count : null;
        calculator.querySelector('#sheet-label-count').textContent = labels !== null && sheets !== null ? String(labels) : '—';
        calculator.querySelector('#sheet-count').textContent = labels !== null && sheets !== null ? String(sheets) : '—';
        calculator.querySelector('#sheet-label-count-value').value = labels !== null && sheets !== null ? String(labels) : '0';
        calculator.querySelector('#sheet-count-value').value = labels !== null && sheets !== null ? String(sheets) : '0';
    };
    const clear = () => { quote.replaceChildren(); offers.replaceChildren(); cart.replaceChildren(); updateSheetDetails(); };
    let sequence = 0;
    let pending = null;
    let timer = null;
    const summary = () => {
        const material = calculator.querySelector('#material_type');
        const width = value('width'); const height = value('height'); const quantity = value('cost');
        const dimensionsValid = /^\d+$/.test(width) && /^\d+$/.test(height) && Number(width) >= 20 && Number(height) >= 20 && Number(width) <= 1000 && Number(height) <= 1000 && Math.min(Number(width), Number(height)) <= 320;
        const quantityValid = /^\d+$/.test(quantity) && Number(quantity) >= 1 && Number(quantity) <= 1000000;
        const items = [
            ['dimensions', 'Dimensions', width && height ? `${width} × ${height} mm` : '', dimensionsValid],
            ['quantity', 'Quantité', quantity ? `${quantity} exemplaires` : '', quantityValid],
            ['material', 'Matériau', material.selectedOptions[0]?.textContent.trim() || '', !!material.value],
            ['printing', 'Impression', textOf('type_of_printing'), !!selected('type_of_printing')],
            ['shape', 'Forme', textOf('shape'), !!selected('shape')],
            ['corner', 'Coins', selected('shape') === 'CL_KWADRAT_PROSTOKAT' ? textOf('corner_type') : 'Sans objet', selected('shape') !== 'CL_KWADRAT_PROSTOKAT' || !!selected('corner_type')],
            ['mode', 'Calculateur', ({ basic: 'Base', advanced: 'Avancé', premium: 'Matériaux premium', sheets: 'Étiquettes en feuilles' })[mode], true],
            ['file', 'Fichiers', `${designCount()} motif${designCount() > 1 ? 's' : ''}`, true],
            ...(mode !== 'basic' && selected('treatment_special_foil') !== 'none' ? [['foil', 'Dorure', `${textOf('treatment_special_foil')} ${textOf(selected('treatment_special_foil') === 'foil-3d' ? 'treatment_foil_3d_color' : 'treatment_foil_3dmax_color')}`, true]] : []),
            ...(mode === 'sheets' ? [['sheet', 'Format de feuille', calculator.querySelector('#sheet-size').selectedOptions[0]?.textContent.trim() || '', true]] : [['application', 'Application', textOf('application_method'), !!selected('application_method')], ['package', 'Emballage', textOf('package'), !!selected('package')]]),
            ...(mode !== 'basic' && mode !== 'premium' ? [['treatment', 'Ennoblissement', textOf('treatment'), !!selected('treatment')]] : []),
            ...(mode !== 'basic' && mode !== 'premium' && selected('treatment') === 'painting' ? [['varnish_type', 'Type de vernis', textOf('treatment_painting_type'), !!selected('treatment_painting_type')]] : []),
            ...(mode !== 'basic' && mode !== 'premium' && selected('treatment') === 'lamination' ? [['lamination_type', 'Type de lamination', textOf('treatment_lamination_type'), !!selected('treatment_lamination_type')]] : []),
            ...(mode !== 'basic' ? [['special_varnish', 'Vernis sélectif', textOf('treatment_special_varnish'), !!selected('treatment_special_varnish')]] : []),
            ...(mode !== 'basic' && mode !== 'sheets' ? [['perforation', 'Perforation', textOf('perforation'), !!selected('perforation')]] : []),
            ...(mode !== 'sheets' && selected('application_method') === 'auto' ? [['roll_count', 'Nombre de rouleaux', value('thimble_count'), true], ['core_diameter', 'Diamètre du mandrin', `${value('thimble_radius')} mm`, true], ['orientation', 'Orientation', selected('winding_method'), true]] : []),
            ...(mode !== 'sheets' && selected('package') === 'carton' ? [['carton_count', 'Nombre de boîtiers', value('carton_count'), true]] : []),
        ];
        document.dispatchEvent(new CustomEvent('yoowii:configuration-update', { detail: { context, steps: items.map(([code, label, value, complete]) => ({ code, label, value, complete, required: true })) } }));
    };
    labelCalculator.prototype.calculate = function () {};
    labelCalculator.prototype.resetPrice = function () {};
    labelCalculator.prototype.setMinQuantityPlaceholder = function () {
        const input = this.container.querySelector('#cost');
        // TODO Label Express: confirm WebAPI quantities below 500 for eligible materials.
        input.min = '1'; input.placeholder = 'min. 1';
    };
    labelCalculator.prototype.addShapeEvent = function () {
        this.container.querySelectorAll('input[name="shape"]').forEach((input) => input.addEventListener('change', () => this.changeShape(input.value)));
    };
    labelCalculator.prototype.addEvents = function () {
        this.setCurrentType('podstawowy');
        const tabs = { podstawowy: 'basic', zaawansowany: 'advanced', specjalny: 'premium', arkusze: 'sheets' };
        Object.entries(tabs).forEach(([supplierMode, yoowiiMode]) => {
            const tab = document.getElementById(this.CALCULATOR_TYPES[supplierMode]);
            tab.setAttribute('role', 'button'); tab.tabIndex = 0;
            const activate = () => { mode = yoowiiMode; this.setCurrentType(supplierMode); disableUnsupported(); changed(); };
            tab.addEventListener('click', activate);
            tab.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); activate(); } });
        });
        this.materialType.addEventListener('change', () => { this.calculator24h.check24h(); this.setMinQuantityPlaceholder(); this.definePrintingType(); });
    };
    const disableUnsupported = () => {
        calculator.querySelector('#application-method-auto').disabled = false;
        calculator.querySelector('#carton').disabled = selected('application_method') === 'auto';
        calculator.querySelectorAll('#material_type option').forEach((option) => { if (option.value && !materials.has(option.value)) option.disabled = true; });
        const finishSection = calculator.querySelector('#refinement-standard').closest('.line');
        finishSection.style.display = mode === 'premium' ? 'none' : '';
        if (mode === 'basic') {
            ['treatment-lack', 'treatment-special-varnish-no', 'treatment-special-foil-no', 'perforation-no'].forEach(id => { calculator.querySelector(`#${id}`).checked = true; });
        }
        if (calculator.querySelector('input[name="type_of_printing"]:checked')?.disabled) calculator.querySelector('#printcmyk').checked = true;
    };
    const configuration = () => {
        const width = value('width'); const height = value('height'); const quantity = value('cost');
        const material = value('material_type'); const shape = selected('shape');
        const corner = shape === 'CL_KWADRAT_PROSTOKAT' ? selected('corner_type') : '';
        if (!/^\d+$/.test(width) || !/^\d+$/.test(height) || !/^\d+$/.test(quantity) || Number(width) < 20 || Number(height) < 20 || Number(width) > 1000 || Number(height) > 1000 || Math.min(Number(width), Number(height)) > 320 || Number(quantity) < 1 || Number(quantity) > 1000000) return null;
        if (!materials.has(material) || (shape === 'CL_KWADRAT_PROSTOKAT' && !corner)) return null;
        const count = designCount();
        if (!Number.isInteger(count) || count < 1 || count > 50 || count > Number(quantity)) return null;
        const designs = designItems();
        if (count > 1 && JSON.parse(designs).length !== count) return null;
        const values = { width, height, quantity, material, printing_type: selected('type_of_printing'), shape, corner, extended: '', designs };
        const sheets = mode === 'sheets';
        const application = sheets ? null : selected('application_method');
        const packaging = sheets ? null : selected('package');
        const treatment = mode === 'premium' || mode === 'basic' ? null : selected('treatment');
        const automaticRoll = application === 'auto' && packaging === 'thimble';
        if (automaticRoll && !selected('winding_method')) return null;
        const extended = {
            mode, application, packaging,
            sheet_size: sheets ? String(Number(value('sheet-size')) + 1) : null,
            treatment, varnish_type: treatment === 'painting' ? selected('treatment_painting_type') : null,
            lamination_type: treatment === 'lamination' ? selected('treatment_lamination_type') : null,
            special_varnish: mode === 'basic' ? null : selected('treatment_special_varnish'), special_foil: mode === 'basic' ? null : selected('treatment_special_foil'),
            perforation: sheets || mode === 'basic' ? null : selected('perforation'),
            carton_count: packaging === 'carton' ? Number(value('carton_count')) : null,
            roll_count: automaticRoll ? Number(value('thimble_count')) : null,
            core_diameter: automaticRoll ? Number(value('thimble_radius')) : null,
            orientation: automaticRoll ? Number(selected('winding_method')) : null,
        };
        // TODO Label Express: confirm WebAPI accepts colour fields from its public calculator.
        extended.foil_color = extended.special_foil === 'foil-3d' ? selected('treatment_foil_3d_color') : extended.special_foil === 'foil-3dmax' ? selected('treatment_foil_3dmax_color') : null;
        values.extended = JSON.stringify(extended);
        return values;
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
            tr.dataset.quantity = String(row.quantity);
            const pick = document.createElement('button');
            pick.type = 'button';
            pick.dataset.quantity = String(row.quantity);
            pick.textContent = row.quantity.toLocaleString('fr-FR');
            pick.setAttribute('aria-label', `Choisir ${row.quantity.toLocaleString('fr-FR')} étiquettes`);
            if (row.quantity === selectedQuantity) { tr.setAttribute('aria-current', 'true'); pick.setAttribute('aria-current', 'true'); }
            qty.append(pick);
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
            if (mode === 'sheets') updateSheetDetails(data.sheet_details);
            quote.innerHTML = data.quote_html;
            const cartForm = quote.querySelector('.yoowii-print-quote > form');
            if (!cartForm && data.ready !== false) throw new Error('Le devis ne peut pas être ajouté au panier.');
            if (cartForm) cart.replaceChildren(cartForm);
            const selectedOffer = Array.isArray(data.offers) ? data.offers.find(row => row.quantity === data.selected_quantity) : null;
            if (!selectedOffer || !Number.isSafeInteger(selectedOffer.total) || selectedOffer.total <= 0 || data.currency !== 'EUR') throw new Error('Le prix ne peut pas être affiché.');
            const title = document.createElement('h3');
            title.textContent = 'Prix total (HT)';
            const amount = document.createElement('p');
            amount.className = 'yoowii-label-price-total';
            amount.textContent = `${(selectedOffer.total / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} € HT`;
            const perItem = document.createElement('p');
            perItem.className = 'yoowii-label-price-unit';
            perItem.textContent = `Soit ${(selectedOffer.total / 100 / selectedOffer.quantity).toLocaleString('fr-FR', { minimumFractionDigits: 4, maximumFractionDigits: 4 })} € HT par pièce`;
            const shipping = document.createElement('p');
            shipping.className = 'yoowii-label-shipping';
            const date = typeof data.shipping_date === 'string' ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(data.shipping_date) : null;
            shipping.textContent = date ? `Expédition estimée : ${date[3]}/${date[2]}/${date[1]}` : 'Expédition estimée : indisponible';
            quote.replaceChildren(title, amount, perItem, shipping);
            showOffers(data.offers, data.selected_quantity);
            message.textContent = data.ready === false ? 'Répartissez les quantités entre les motifs pour ajouter au panier.' : '';
        } catch (error) {
            if (version !== sequence || error.name === 'AbortError') return;
            clear(); message.textContent = error.message || 'Le prix ne peut pas être calculé pour le moment.';
        }
    };
    const changed = () => {
        ++sequence; if (pending) pending.abort(); clearTimeout(timer); clear(); disableUnsupported(); summary();
        const values = configuration();
        if (!values) { message.textContent = 'Complétez les dimensions et la quantité.'; return; }
        message.textContent = 'Calcul du prix en cours…';
        const version = sequence;
        timer = setTimeout(() => calculate(version, values), 500);
    };
    let supplierCalculator;
    try { supplierCalculator = new labelCalculator('product-calculator'); new labelFileList('product-calculator'); disableUnsupported(); }
    catch (error) { message.textContent = 'Le configurateur ne peut pas être chargé. Veuillez réessayer.'; return; }
    calculator.addEventListener('input', (event) => {
        if (event.target.id === 'width' || event.target.id === 'height') {
            supplierCalculator.calculatorApplicationInstance.setCartonAvailability(true);
        }
    });
    calculator.addEventListener('input', changed);
    calculator.addEventListener('change', changed);
    offers.addEventListener('click', (event) => {
        const row = event.target.closest('tr[data-quantity]');
        if (!row || !offers.contains(row)) return;
        const input = calculator.querySelector('#cost');
        if (input.value === row.dataset.quantity) return;
        input.value = row.dataset.quantity;
        input.dispatchEvent(new Event('input', { bubbles: true }));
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
    calculator.querySelector('#material_info_link')?.addEventListener('click', (event) => { event.preventDefault(); message.textContent = 'Les matériaux proposés sont affichés dans la liste.'; });
    window.addEventListener('load', summary, { once: true });
    changed();
})();

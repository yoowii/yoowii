/* The supplier's form handles presentation. The Symfony form remains the only quote submission. */
(() => {
    'use strict';

    const root = document.querySelector('[data-label-express]');
    const quoteForm = document.querySelector('[data-label-quote-form]');
    if (!root || !quoteForm) return;

    const calculator = root.querySelector('#product-calculator');
    const message = root.querySelector('[data-label-message]');
    const summary = root.querySelector('[data-label-summary]');
    const button = root.querySelector('[data-label-calculate]');
    const selected = (name) => calculator.querySelector(`input[name="${name}"]:checked`)?.value || '';
    const textOf = (name) => {
        const input = calculator.querySelector(`input[name="${name}"]:checked`);
        return input?.id ? calculator.querySelector(`label[for="${input.id}"]`)?.textContent.trim() || input.value : '';
    };
    const setMessage = (text) => { message.textContent = text; };
    const updateSummary = () => {
        summary.replaceChildren();
        const material = calculator.querySelector('#material_type');
        const rows = [
            ['Dimensions', `${calculator.querySelector('#width').value} × ${calculator.querySelector('#height').value} mm`],
            ['Quantité', calculator.querySelector('#cost').value],
            ['Matériau', material.selectedOptions[0]?.textContent.trim() || ''],
            ['Impression', textOf('type_of_printing')],
            ['Forme', textOf('shape')],
            ['Coins', selected('shape') === 'CL_KWADRAT_PROSTOKAT' ? textOf('corner_type') : 'Sans objet'],
            ['Fichier', '1 motif'], ['Application', 'Manuelle'], ['Emballage', 'En bobine'],
        ];
        for (const [label, value] of rows) {
            const item = document.createElement('li');
            const title = document.createElement('strong');
            title.textContent = `${label} : `;
            item.append(title, document.createTextNode(value));
            summary.append(item);
        }
    };

    // Override the legacy WordPress pricing, WooCommerce summary and invalid selector.
    labelCalculator.prototype.calculate = function () { updateSummary(); };
    labelCalculator.prototype.resetPrice = function () {};
    labelCalculator.prototype.addShapeEvent = function () {
        this.container.querySelectorAll('input[name="shape"]').forEach((input) => {
            input.addEventListener('change', () => this.changeShape(input.value));
        });
    };
    labelCalculator.prototype.addEvents = function () {
        this.setCurrentType('podstawowy');
        this.materialType.addEventListener('change', () => {
            this.calculator24h.check24h();
            this.setMinQuantityPlaceholder();
            this.definePrintingType();
        });
    };

    const supportedMaterials = new Set(['CL_PPKS', 'CL_PPKM', 'CL_PPBKS', 'CL_PPBKM', 'CL_PPTKS']);
    const unsupported = () => {
        calculator.querySelectorAll('.type-tab:not(#type-primary)').forEach((tab) => {
            tab.setAttribute('aria-disabled', 'true');
            tab.title = 'Disponible prochainement';
        });
        calculator.querySelectorAll('#file-quantity-2, #file-quantity-more, #application-method-auto, #carton').forEach((input) => {
            input.disabled = true;
            input.title = 'Disponible prochainement';
        });
        calculator.querySelectorAll('#material_type option').forEach((option) => {
            if (option.value && !supportedMaterials.has(option.value)) option.disabled = true;
        });
    };
    try {
        new labelCalculator('product-calculator');
        new labelFileList('product-calculator');
        unsupported();
        updateSummary();
        button.disabled = false;
    } catch (error) {
        setMessage('Le configurateur ne peut pas être chargé. Veuillez réessayer.');
        return;
    }
    calculator.addEventListener('input', () => { setMessage(''); updateSummary(); });
    calculator.addEventListener('change', () => { unsupported(); setMessage(''); updateSummary(); });
    calculator.querySelectorAll('.type-tab:not(#type-primary)').forEach((tab) => {
        tab.addEventListener('click', () => setMessage('Ce type de calculateur sera disponible prochainement.'));
    });
    const info = calculator.querySelector('#material_info_link');
    info?.addEventListener('click', (event) => {
        event.preventDefault();
        setMessage('Les matériaux proposés sont affichés dans la liste.');
    });
    button.addEventListener('click', () => {
        const width = calculator.querySelector('#width').value;
        const height = calculator.querySelector('#height').value;
        const quantity = calculator.querySelector('#cost').value;
        const material = calculator.querySelector('#material_type').value;
        const shape = selected('shape');
        const corner = shape === 'CL_KWADRAT_PROSTOKAT' ? selected('corner_type') : '';
        if (!/^\d+$/.test(width) || !/^\d+$/.test(height) || !/^\d+$/.test(quantity) || Number(width) < 20 || Number(height) < 20 || Number(width) > 1000 || Number(height) > 1000 || Math.min(Number(width), Number(height)) > 320 || Number(quantity) < 500 || Number(quantity) > 1000000) {
            setMessage('Vérifiez les dimensions et la quantité : minimum 500 étiquettes.');
            return;
        }
        if (!supportedMaterials.has(material) || selected('file_quantity') !== 'one' || selected('application_method') !== 'manual' || selected('package') !== 'thimble' || selected('treatment') !== 'lack' || selected('perforation') !== 'no' || (shape === 'CL_KWADRAT_PROSTOKAT' && !corner)) {
            setMessage('Cette configuration ne peut pas encore être tarifée.');
            return;
        }
        const values = { width, height, quantity, material, printing_type: selected('type_of_printing'), shape, corner };
        for (const [name, value] of Object.entries(values)) {
            const input = quoteForm.querySelector(`[name$="[${name}]"]`);
            if (!input) { setMessage('Le formulaire de devis est indisponible.'); return; }
            input.value = value;
            if (input.value !== value) { setMessage('Cette option ne peut pas encore être tarifée.'); return; }
        }
        button.disabled = true;
        quoteForm.requestSubmit();
    });
})();

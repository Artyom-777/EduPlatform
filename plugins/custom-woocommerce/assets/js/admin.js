(function () {
    'use strict';
})();
document.addEventListener('DOMContentLoaded', function () {
    const productTypeSelect = document.getElementById('cwc_product_type');
    const simpleProductFields = document.getElementById('cwc-simple-product-fields');

    if (!productTypeSelect || !simpleProductFields) {
        return;
    }

    function toggleProductFields() {
        const selectedType = productTypeSelect.value;

        if (selectedType === 'simple') {
            simpleProductFields.style.display = '';
        } else {
            simpleProductFields.style.display = 'none';
        }
    }

    productTypeSelect.addEventListener('change', toggleProductFields);

    toggleProductFields();
});



document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('cwc-product-attributes');
    const addButton = document.getElementById('cwc-add-attribute');

    if (!container || !addButton) {
        return;
    }

    const attributesData = JSON.parse(
        container.dataset.attributes || '{}'
    );

    /**
     * Get the next available row index.
     */
    let nextIndex = 0;

    container.querySelectorAll('.cwc-attribute-row').forEach(row => {
        const input = row.querySelector('[name*="attribute_id"]');

        if (!input) return;

        const match = input.name.match(/cwc_attributes\[(\d+)\]/);

        if (match) {
            nextIndex = Math.max(nextIndex, Number(match[1]) + 1);
        }
    });

    /**
     * Render selected options as tags.
     */
    function renderTags(multiselect) {
        const selectedContainer = multiselect.querySelector(
            '.cwc-selected-options'
        );
    
        const inputs = multiselect.querySelectorAll(
            '.cwc-option-item input[type="checkbox"], ' +
            '.cwc-option-item input[type="radio"]'
        );
    
        selectedContainer.innerHTML = '';
    
        inputs.forEach(input => {
            if (!input.checked) return;
    
            const label = input.closest('.cwc-option-item');
            const name = label.querySelector('span').textContent;
    
            const tag = document.createElement('span');
            tag.className = 'cwc-selected-tag';
    
            const text = document.createElement('span');
            text.textContent = name;
    
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.textContent = '×';
            removeButton.setAttribute('aria-label', 'Remove ' + name);
    
            removeButton.addEventListener('click', function () {
                input.checked = false;
                renderTags(multiselect);
            });
    
            tag.append(text, removeButton);
            selectedContainer.appendChild(tag);
        });
    }

    /**
     * Filter options by search text.
     */
    function filterOptions(multiselect) {
        const search = multiselect.querySelector('.cwc-options-search');
        const query = search.value.toLowerCase();

        multiselect.querySelectorAll('.cwc-option-item').forEach(item => {
            const name = item.querySelector('span').textContent.toLowerCase();

            item.hidden = !name.includes(query);
        });
    }

    /**
     * Build option checkboxes.
     */
    function populateOptions(
        multiselect,
        attributeId,
        selectedIds = [],
        inputType = 'checkbox'
    ) {
        const dropdown = multiselect.querySelector('.cwc-options-dropdown');
        const search = multiselect.querySelector('.cwc-options-search');
    
        dropdown.innerHTML = '';
        search.value = '';
    
        const attribute = attributesData[attributeId];
    
        if (!attribute) {
            renderTags(multiselect);
            return;
        }
    
        // Only supported input types.
        const type = inputType === 'radio' ? 'radio' : 'checkbox';
    
        attribute.terms.forEach(term => {
            const label = document.createElement('label');
            label.className = 'cwc-option-item';
    
            const input = document.createElement('input');
    
            input.type = type;
            input.name = multiselect.dataset.inputName;
            input.value = term.term_id;
    
            input.checked = type === 'radio'
                ? Number(selectedIds[0]) === Number(term.term_id)
                : selectedIds.includes(Number(term.term_id));
    
            const text = document.createElement('span');
            text.textContent = term.name;
    
            input.addEventListener('change', function () {
                renderTags(multiselect);
            });
    
            label.append(input, text);
            dropdown.appendChild(label);
        });
    
        renderTags(multiselect);
        filterOptions(multiselect);
    }

    /**
     * Initialize existing attribute rows.
     */
    function initializeMultiselect(multiselect) {
        const search = multiselect.querySelector('.cwc-options-search');
        const dropdown = multiselect.querySelector('.cwc-options-dropdown');
    
        if (!search || !dropdown) return;
    
        search.addEventListener('focus', function () {
            dropdown.classList.add('is-open');
        });
    
        search.addEventListener('input', function () {
            dropdown.classList.add('is-open');
            filterOptions(multiselect);
        });
    
        multiselect.querySelectorAll(
            '.cwc-option-item input[type="checkbox"], ' +
            '.cwc-option-item input[type="radio"]'
        ).forEach(input => {
            input.addEventListener('change', function () {
                renderTags(multiselect);
            });
        });
    
        renderTags(multiselect);
    }

    /**
     * Initialize existing attribute rows.
     */
    container.querySelectorAll('.cwc-attribute-row').forEach(row => {
        const multiselect = row.querySelector('.cwc-multiselect');
        const attributeSelect = row.querySelector('.cwc-attribute-select');

        if (!multiselect || !attributeSelect) {
            return;
        }

        const indexMatch = multiselect.querySelector(
            '.cwc-option-item input'
        )?.name.match(/cwc_attributes\[(\d+)\]/);

        const index = indexMatch ? indexMatch[1] : '0';

        multiselect.dataset.inputName =
            `cwc_attributes[${index}][options][]`;

            initializeMultiselect(multiselect);

        attributeSelect.addEventListener('change', function () {
            const productType = document.getElementById('cwc_product_type')?.value;

            const inputType = productType === 'simple'
                ? 'radio'
                : 'checkbox';

            populateOptions(multiselect, this.value, [], inputType);
        });
    });

    /**
     * Create a new attribute row.
     */
    function createAttributeRow(index) {
        const row = document.createElement('div');
        row.className = 'cwc-attribute-row';

        const attributeLabel = document.createElement('label');
        attributeLabel.innerHTML = '<strong>Attribute</strong>';

        const attributeSelect = document.createElement('select');
        attributeSelect.name =
            `cwc_attributes[${index}][attribute_id]`;
        attributeSelect.className = 'widefat cwc-attribute-select';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Select attribute';
        attributeSelect.appendChild(defaultOption);

        Object.entries(attributesData).forEach(([id, attribute]) => {
            const option = document.createElement('option');
            option.value = id;
            option.textContent = attribute.label;
            attributeSelect.appendChild(option);
        });

        const optionsLabel = document.createElement('label');
        optionsLabel.innerHTML = '<strong>Options</strong>';

        const multiselect = document.createElement('div');
        multiselect.className = 'cwc-multiselect';
        multiselect.dataset.inputName =
            `cwc_attributes[${index}][options][]`;

        const search = document.createElement('input');
        search.type = 'search';
        search.className = 'widefat cwc-options-search';
        search.placeholder = 'Search options...';
        search.autocomplete = 'off';

        const selected = document.createElement('div');
        selected.className = 'cwc-selected-options';

        const dropdown = document.createElement('div');
        dropdown.className = 'cwc-options-dropdown';

        multiselect.append(search, selected, dropdown);

        const visibleLabel = document.createElement('label');
        const visibleCheckbox = document.createElement('input');
        visibleCheckbox.type = 'checkbox';
        visibleCheckbox.name = `cwc_attributes[${index}][visible]`;
        visibleCheckbox.value = '1';

        visibleLabel.append(
            visibleCheckbox,
            document.createTextNode(' Visible on product page')
        );

        const variationLabel = document.createElement('label');
        const variationCheckbox = document.createElement('input');
        variationCheckbox.type = 'checkbox';
        variationCheckbox.name = `cwc_attributes[${index}][variation]`;
        variationCheckbox.value = '1';

        variationLabel.append(
            variationCheckbox,
            document.createTextNode(' Used for variations')
        );

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'button cwc-remove-attribute';
        removeButton.textContent = 'Remove';

        row.append(
            attributeLabel,
            attributeSelect,
            document.createElement('br'),
            optionsLabel,
            multiselect,
            document.createElement('br'),
            visibleLabel,
            document.createElement('br'),
            variationLabel,
            document.createElement('br'),
            removeButton,
            document.createElement('hr')
        );

        initializeMultiselect(multiselect);

        if (attributeSelect && multiselect) {
        
            attributeSelect.addEventListener('change', function () {
        
                const productType = document.getElementById('cwc_product_type')?.value;
        
                const inputType = productType === 'simple'
                    ? 'radio'
                    : 'checkbox';
        
                populateOptions(multiselect, this.value, [], inputType);
            });
        }

        return row;
    }

    /**
     * Add attribute row.
     */
    addButton.addEventListener('click', function () {
        container.appendChild(createAttributeRow(nextIndex));
        nextIndex++;
    });

    /**
     * Remove attribute row.
     */
    container.addEventListener('click', function (event) {
        const removeButton = event.target.closest('.cwc-remove-attribute');

        if (removeButton) {
            removeButton.closest('.cwc-attribute-row').remove();
        }
    });

    /**
     * Close dropdowns when clicking outside.
     */
    document.addEventListener('click', function (event) {
        container.querySelectorAll('.cwc-multiselect').forEach(multiselect => {
            if (!multiselect.contains(event.target)) {
                multiselect.querySelector(
                    '.cwc-options-dropdown'
                )?.classList.remove('is-open');
            }
        });
    });
});


document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('cwc-variation-create-form');
    const createButton = document.getElementById('cwc-create-variation');
    // Product Image: WordPress Media Library.
    const uploadButton = document.getElementById('cwc-upload-product-image');
    const removeButton = document.getElementById('cwc-remove-product-image');
    const imageInput = document.getElementById('cwc_product_image_id');
    const imagePreview = document.getElementById('cwc-product-image-preview');

        // Variation main image.
        const variationUploadButton = document.getElementById(
            'cwc-upload-variation-image'
        );
    
        const variationRemoveButton = document.getElementById(
            'cwc-remove-variation-image'
        );
    
        const variationImageInput = document.getElementById(
            'cwc-variation-image-id'
        );
    
        const variationImagePreview = document.getElementById(
            'cwc-variation-image-preview'
        );
    
        if (
            variationUploadButton &&
            variationRemoveButton &&
            variationImageInput &&
            variationImagePreview
        ) {
            let variationImageFrame;
    
            variationUploadButton.addEventListener('click', function (event) {
                event.preventDefault();
    
                if (!variationImageFrame) {
                    variationImageFrame = wp.media({
                        title: 'Select Variation Image',
                        button: { text: 'Use this image' },
                        multiple: false,
                        library: { type: 'image' }
                    });
    
                    variationImageFrame.on('select', function () {
                        const attachment = variationImageFrame
                            .state()
                            .get('selection')
                            .first()
                            .toJSON();
    
                        variationImageInput.value = attachment.id;
                        variationImagePreview.innerHTML = '';
    
                        const image = document.createElement('img');
                        image.src = attachment.url;
                        image.alt = '';
                        image.style.maxWidth = '150px';
    
                        variationImagePreview.appendChild(image);
                        variationRemoveButton.disabled = false;
                    });
                }
    
                variationImageFrame.open();
            });
    
            variationRemoveButton.addEventListener('click', function (event) {
                event.preventDefault();
    
                variationImageInput.value = '';
                variationImagePreview.innerHTML = '';
                variationRemoveButton.disabled = true;
            });
        }

            // Variation Gallery.
    const galleryUploadButton = document.getElementById(
        'cwc-upload-variation-gallery'
    );

    const galleryIdsInput = document.getElementById(
        'cwc-variation-gallery-ids'
    );

    const galleryPreview = document.getElementById(
        'cwc-variation-gallery-preview'
    );

    if (galleryUploadButton && galleryIdsInput && galleryPreview) {
        let galleryFrame;
        let galleryIds = [];

        function renderGallery() {
            galleryPreview.innerHTML = '';

            galleryIds.forEach(function (id) {
                const item = document.createElement('div');
                item.className = 'cwc-gallery-item';
                item.style.display = 'inline-block';
                item.style.margin = '5px';

                const image = document.createElement('img');
                image.style.width = '80px';
                image.style.height = '80px';
                image.style.objectFit = 'cover';

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.textContent = '×';
                removeButton.className = 'button';

                item.appendChild(image);
                item.appendChild(removeButton);
                galleryPreview.appendChild(item);

                removeButton.addEventListener('click', function () {
                    galleryIds = galleryIds.filter(function (imageId) {
                        return imageId !== id;
                    });

                    galleryIdsInput.value = galleryIds.join(',');
                    renderGallery();
                });

                wp.media.attachment(id).fetch().then(function (attachment) {
                    image.src = attachment.url;
                    image.alt = '';
                });
            });

            galleryIdsInput.value = galleryIds.join(',');
        }

        galleryUploadButton.addEventListener('click', function (event) {
            event.preventDefault();

            if (!galleryFrame) {
                galleryFrame = wp.media({
                    title: 'Select Variation Gallery Images',
                    button: {
                        text: 'Add Images'
                    },
                    multiple: true,
                    library: {
                        type: 'image'
                    }
                });

                galleryFrame.on('select', function () {
                    const selection = galleryFrame
                        .state()
                        .get('selection');

                    selection.each(function (attachment) {
                        const id = Number(attachment.get('id'));

                        if (!galleryIds.includes(id)) {
                            galleryIds.push(id);
                        }
                    });

                    renderGallery();
                });
            }

            galleryFrame.open();
        });
    }
    
        if (uploadButton && removeButton && imageInput && imagePreview) {
            let mediaFrame;
    
            uploadButton.addEventListener('click', function (event) {
                event.preventDefault();
    
                if (mediaFrame) {
                    mediaFrame.open();
                    return;
                }
    
                mediaFrame = wp.media({
                    title: 'Select Product Image',
                    button: {
                        text: 'Use this image'
                    },
                    multiple: false,
                    library: {
                        type: 'image'
                    }
                });
    
                mediaFrame.on('select', function () {
                    const attachment = mediaFrame
                        .state()
                        .get('selection')
                        .first()
                        .toJSON();
    
                    imageInput.value = attachment.id;
    
                    imagePreview.innerHTML = '';
    
                    const image = document.createElement('img');
                    image.src = attachment.url;
                    image.alt = '';
                    image.style.maxWidth = '150px';
                    image.style.height = 'auto';
    
                    imagePreview.appendChild(image);
    
                    removeButton.disabled = false;
                });
    
                mediaFrame.open();
            });
    
            removeButton.addEventListener('click', function (event) {
                event.preventDefault();
    
                imageInput.value = '';
                imagePreview.innerHTML = '';
    
                removeButton.disabled = true;
            });
        }

        if (!wrapper || !createButton) {
            return;
        }

        const variationFields = wrapper.querySelectorAll(
            'input[name], select[name], textarea[name]'
        );
        
        // Disable variation fields only when the main product form is submitted.
        const productForm = wrapper.closest('form');
        
        if (productForm) {
            productForm.addEventListener('submit', function () {
                variationFields.forEach(function (field) {
                    field.disabled = true;
                });
            });
        }

        createButton.addEventListener('click', function () {
            const actionUrl = wrapper.dataset.actionUrl;

            if (!actionUrl) {
                return;
            }

            const form = document.createElement('form');

            form.method = 'POST';
            form.action = actionUrl;
            form.style.display = 'none';

            const fields = wrapper.querySelectorAll(
                'input[name], select[name], textarea[name]'
            );

            fields.forEach(function (field) {
                if (
                    (field.type === 'checkbox' || field.type === 'radio') &&
                    !field.checked
                ) {
                    return;
                }

                if (field.tagName === 'SELECT' && field.multiple) {
                    Array.from(field.selectedOptions).forEach(function (option) {
                        appendHiddenField(form, field.name, option.value);
                    });

                    return;
                }

                appendHiddenField(form, field.name, field.value);
            });

            document.body.appendChild(form);

            form.submit();
        });

        function appendHiddenField(form, name, value) {
            const input = document.createElement('input');

            input.type = 'hidden';
            input.name = name;
            input.value = value;

            form.appendChild(input);
        }



    // Delete product variation via AJAX.
    const variationsWrapper = document.getElementById('cwc-product-variations');

    if (variationsWrapper) {
        const ajaxUrl = variationsWrapper.dataset.ajaxUrl;
        const nonce = variationsWrapper.dataset.nonce;
        const productId = variationsWrapper.dataset.productId;

        variationsWrapper.addEventListener('click', async function (event) {
            const deleteButton = event.target.closest('.cwc-delete-variation');

            if (!deleteButton) {
                return;
            }

            const confirmed = window.confirm(
                'Are you sure you want to delete this variation?'
            );

            if (!confirmed) {
                return;
            }

            const variationId = deleteButton.dataset.variationId;

            const formData = new FormData();
            formData.append('action', 'cwc_delete_variation');
            formData.append('nonce', nonce);
            formData.append('variation_id', variationId);
            formData.append('product_id', productId);

            deleteButton.disabled = true;

            try {
                const response = await fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(
                        result.data?.message || 'Could not delete variation.'
                    );
                }

                // Remove the variation row from the table.
                const row = deleteButton.closest('tr');

                if (row) {
                    row.remove();
                }

            } catch (error) {
                window.alert(error.message);
                deleteButton.disabled = false;
            }
        });
    }

});


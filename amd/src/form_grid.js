/**
 * Javascript module for Clickable Boxes form.
 *
 * @module     mod_clickableboxes/form_grid
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const updateSortOrder = () => {
    const selector = '#clickableboxes-admin-grid .clickablebox-admin-card';
    const cards = document.querySelectorAll(selector);

    cards.forEach((card, index) => {
        const target = card.dataset.target;
        const input = document.querySelector(`input[name="boxsortorder[${target}]"]`);

        if (input) {
            input.value = index + 1;
        }
    });
};

export const init = (strings) => {
    const initGrid = () => {
        const maxRepeatsInput = document.querySelector('input[name="box_repeats"]');
        if (!maxRepeatsInput) {
            return;
        }

        const maxRepeats = parseInt(maxRepeatsInput.value, 10);
        if (isNaN(maxRepeats) || maxRepeats === 0) {
            return;
        }

        const firstItem = document.querySelector('[id^="fitem_id_boxheading_0"]');
        if (!firstItem) {
            return;
        }

        const gridHtml = document.createElement('div');
        gridHtml.id = 'clickableboxes-admin-grid';

        const createBackButton = (id) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.id = id;
            btn.className = 'back-to-grid-btn btn btn-secondary mb-3 mt-3';
            btn.style.display = 'none';
            btn.innerHTML = `&larr; ${strings.backtogrid}`;
            return btn;
        };

        const backBtnTop = createBackButton('back-to-grid-btn-top');
        const backBtnBottom = createBackButton('back-to-grid-btn-bottom');

        firstItem.parentNode.insertBefore(gridHtml, firstItem);
        firstItem.parentNode.insertBefore(backBtnTop, firstItem);

        const grid = document.getElementById('clickableboxes-admin-grid');
        const addBoxBtn = document.querySelector('input[name="box_add_fields"]');

        const addBoxBtnContainer = addBoxBtn
            ? addBoxBtn.closest('.form-group, .fitem')
            : null;

        if (addBoxBtnContainer) {
            addBoxBtnContainer.parentNode.insertBefore(backBtnBottom, addBoxBtnContainer);
        } else {
            firstItem.parentNode.appendChild(backBtnBottom);
        }

        for (let i = 0; i < maxRepeats; i++) {
            const elements = [
                ...document.querySelectorAll(`[id="fitem_id_boxheading_${i}"]`),
                ...document.querySelectorAll(`[id="fitem_id_boximage_${i}"]`),
                ...document.querySelectorAll(`[id="fitem_id_boximagealt_${i}"]`),
                ...document.querySelectorAll(`[id="fgroup_id_boxlinkgroup_${i}"]`),
                ...document.querySelectorAll(`[id="fgroup_id_boxnamegroup_${i}"]`),
                ...document.querySelectorAll(`[id="fitem_id_boxcontent_${i}"]`)
            ];

            elements.forEach(el => {
                el.classList.add(`admin-box-group-${i}`);
                el.classList.add('clickablebox-visually-hidden');
            });

            const linkGroupId = `[id="fgroup_id_boxlinkgroup_${i}"]`;
            const linkGroupWrapper = document.querySelector(linkGroupId);

            const linkInput = linkGroupWrapper
                ? linkGroupWrapper.querySelector('input[type="text"]')
                : null;

            const targetCb = linkGroupWrapper
                ? linkGroupWrapper.querySelector('input[type="checkbox"]')
                : null;

            if (linkInput && targetCb) {
                const toggleCheckbox = () => {
                    const label = targetCb.closest('label');
                    if (linkInput.value.trim() === '') {
                        targetCb.disabled = true;
                        label.classList.add('clickablebox-disabled-label');
                    } else {
                        targetCb.disabled = false;
                        label.classList.remove('clickablebox-disabled-label');
                    }
                };

                linkInput.addEventListener('input', toggleCheckbox);
                linkInput.addEventListener('change', toggleCheckbox);
                toggleCheckbox();
            }

            const nameGroupId = `[id="fgroup_id_boxnamegroup_${i}"]`;
            const nameGroupWrapper = document.querySelector(nameGroupId);

            const boxNameInput = nameGroupWrapper
                ? nameGroupWrapper.querySelector('input[type="text"]')
                : null;

            const customName = boxNameInput ? boxNameInput.value.trim() : '';
            const defaultTitle = strings.boxnumber.replace('###', (i + 1));
            const boxTitle = customName || defaultTitle;

            const editBtn = document.createElement('button');
            editBtn.type = 'button';
            editBtn.className = 'edit-box-btn';
            editBtn.innerHTML = '<i class="fa fa-pencil fa-solid fa-pen" aria-hidden="true"></i>';

            const deleteBtn = document.createElement('button');
            deleteBtn.type = 'button';
            // Aggiunta la classe text-danger per il cestino
            deleteBtn.className = 'delete-box-btn text-danger';

            const trashIcon = '<i class="fa fa-trash fa-solid fa-trash-can" aria-hidden="true"></i>';
            deleteBtn.innerHTML = trashIcon;

            const card = document.createElement('div');
            card.className = 'clickablebox-admin-card';
            card.draggable = true;
            card.dataset.target = i;

            card.innerHTML = `<strong class="card-title-text">${boxTitle}</strong>`;

            card.appendChild(editBtn);
            card.appendChild(deleteBtn);
            grid.appendChild(card);
        }

        // Global Event Delegation
        document.addEventListener('click', (e) => {
            const editBtn = e.target.closest('.edit-box-btn');

            if (editBtn) {
                e.stopPropagation();
                const card = editBtn.closest('.clickablebox-admin-card');

                if (!card) {
                    return;
                }

                const target = card.dataset.target;

                grid.classList.add('clickablebox-visually-hidden');

                if (addBoxBtnContainer) {
                    addBoxBtnContainer.classList.add('clickablebox-visually-hidden');
                }

                const boxGroups = document.querySelectorAll(`.admin-box-group-${target}`);
                boxGroups.forEach(el => {
                    el.classList.remove('clickablebox-visually-hidden');
                });

                backBtnTop.style.display = 'inline-block';
                backBtnBottom.style.display = 'inline-block';
                return;
            }

            const deleteBtn = e.target.closest('.delete-box-btn');

            if (deleteBtn) {
                e.stopPropagation();
                const card = deleteBtn.closest('.clickablebox-admin-card');

                if (!card) {
                    return;
                }

                const target = card.dataset.target;

                if (confirm(strings.deleteconfirm)) {
                    const inputName = `input[name="boxdeleted[${target}]"]`;
                    const deletedInput = document.querySelector(inputName);

                    if (deletedInput) {
                        deletedInput.value = 1;
                    }

                    card.style.transition = 'opacity 0.3s ease';
                    card.style.opacity = '0';

                    setTimeout(() => {
                        card.remove();
                        updateSortOrder();
                    }, 300);
                }
                return;
            }

            const backBtnClick = e.target.closest('.back-to-grid-btn');

            if (backBtnClick) {
                for (let i = 0; i < maxRepeats; i++) {
                    const groupElements = document.querySelectorAll(`.admin-box-group-${i}`);
                    groupElements.forEach(el => {
                        el.classList.add('clickablebox-visually-hidden');
                    });

                    const nameGroupId = `[id="fgroup_id_boxnamegroup_${i}"]`;
                    const nameGroupWrapper = document.querySelector(nameGroupId);

                    const customNameInput = nameGroupWrapper
                        ? nameGroupWrapper.querySelector('input[type="text"]')
                        : null;

                    const customName = customNameInput ? customNameInput.value.trim() : '';
                    const defaultTitle = strings.boxnumber.replace('###', (i + 1));

                    const card = document.querySelector(`.clickablebox-admin-card[data-target="${i}"]`);

                    if (card) {
                        const titleEl = card.querySelector('.card-title-text');

                        if (titleEl) {
                            titleEl.textContent = customName || defaultTitle;
                        }
                    }
                }

                backBtnTop.style.display = 'none';
                backBtnBottom.style.display = 'none';

                grid.classList.remove('clickablebox-visually-hidden');

                if (addBoxBtnContainer) {
                    addBoxBtnContainer.classList.remove('clickablebox-visually-hidden');
                }
            }
        });

        // Drag & Drop
        let draggedCard = null;

        document.addEventListener('dragstart', (e) => {
            const card = e.target.closest('.clickablebox-admin-card');

            if (card) {
                draggedCard = card;
                card.style.opacity = '0.4';
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/html', card.innerHTML);
            }
        });

        document.addEventListener('dragover', (e) => {
            const card = e.target.closest('.clickablebox-admin-card');

            if (card) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
            }
        });

        document.addEventListener('dragenter', (e) => {
            const card = e.target.closest('.clickablebox-admin-card');

            if (card) {
                e.preventDefault();
                card.classList.add('drag-over');
            }
        });

        document.addEventListener('dragleave', (e) => {
            const card = e.target.closest('.clickablebox-admin-card');

            if (card && !card.contains(e.relatedTarget)) {
                card.classList.remove('drag-over');
            }
        });

        document.addEventListener('drop', (e) => {
            const card = e.target.closest('.clickablebox-admin-card');

            if (card) {
                e.preventDefault();
                e.stopPropagation();
                card.classList.remove('drag-over');

                if (draggedCard && draggedCard !== card) {
                    const cardsNodeList = grid.querySelectorAll('.clickablebox-admin-card');
                    const allCards = Array.from(cardsNodeList);

                    const draggedIndex = allCards.indexOf(draggedCard);
                    const targetIndex = allCards.indexOf(card);

                    if (draggedIndex < targetIndex) {
                        card.parentNode.insertBefore(draggedCard, card.nextSibling);
                    } else {
                        card.parentNode.insertBefore(draggedCard, card);
                    }

                    updateSortOrder();
                }
            }
        });

        document.addEventListener('dragend', () => {
            if (draggedCard) {
                draggedCard.style.opacity = '1';
            }

            const cards = document.querySelectorAll('.clickablebox-admin-card');
            cards.forEach(el => {
                el.classList.remove('drag-over');
            });
        });

        updateSortOrder();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initGrid);
    } else {
        initGrid();
    }
};

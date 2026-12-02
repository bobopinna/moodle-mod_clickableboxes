/**
 * Global Pointer-based drag and drop for Clickable Boxes.
 * Uses Event Delegation to survive Moodle AJAX editing toggles.
 *
 * @module     mod_clickableboxes/dragdrop
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';

let isinitialized = false;

export const init = () => {
    // Garantisce che il listener globale venga registrato una sola volta
    if (isinitialized) {
        return;
    }
    isinitialized = true;

    let draggedcard = null;
    let ghostcard = null;
    let offsetx = 0;
    let offsety = 0;
    let currentgrid = null;
    let currentcmid = null;

    const onpointermove = (e) => {
        if (!ghostcard || !draggedcard || !currentgrid) {
            return;
        }

        ghostcard.style.left = `${e.clientX - offsetx}px`;
        ghostcard.style.top = `${e.clientY - offsety}px`;

        const hovered = document.elementFromPoint(e.clientX, e.clientY);
        const targetcard = hovered ? hovered.closest('.clickablebox-card-wrapper') : null;

        if (targetcard && targetcard !== draggedcard && currentgrid.contains(targetcard)) {
            const allcards = Array.from(currentgrid.querySelectorAll('.clickablebox-card-wrapper'));
            const draggedindex = allcards.indexOf(draggedcard);
            const targetindex = allcards.indexOf(targetcard);

            if (draggedindex < targetindex) {
                targetcard.parentNode.insertBefore(draggedcard, targetcard.nextSibling);
            } else {
                targetcard.parentNode.insertBefore(draggedcard, targetcard);
            }
        }
    };

    const onpointerup = () => {
        if (!draggedcard) {
            return;
        }

        document.removeEventListener('pointermove', onpointermove);
        document.removeEventListener('pointerup', onpointerup);

        if (ghostcard) {
            ghostcard.remove();
            ghostcard = null;
        }

        draggedcard.style.opacity = '1';
        draggedcard = null;
        document.body.style.userSelect = '';

        if (currentcmid && currentgrid) {
            saveneworder(currentcmid, currentgrid);
        }

        currentgrid = null;
        currentcmid = null;
    };

    // Ascoltatore globale sul Document
    document.addEventListener('pointerdown', (e) => {
        const handle = e.target.closest('.clickableboxes-drag-handle');

        // Se non hanno cliccato su una maniglia, o se la maniglia è invisibile, ignora
        if (!handle || handle.offsetParent === null) {
            return;
        }

        const card = handle.closest('.clickablebox-card-wrapper');
        const grid = handle.closest('[class*="mod-clickableboxes-grid-"]');

        if (!card || !grid) {
            return;
        }

        // Estraiamo l'ID del modulo dinamicamente dalla classe della griglia
        const match = grid.className.match(/mod-clickableboxes-grid-(\d+)/);
        if (!match) {
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        currentcmid = match[1];
        currentgrid = grid;
        draggedcard = card;

        const rect = card.getBoundingClientRect();
        offsetx = e.clientX - rect.left;
        offsety = e.clientY - rect.top;

        ghostcard = card.cloneNode(true);
        ghostcard.style.position = 'fixed';
        ghostcard.style.zIndex = '999999';
        ghostcard.style.pointerEvents = 'none';
        ghostcard.style.width = `${rect.width}px`;
        ghostcard.style.height = `${rect.height}px`;
        ghostcard.style.left = `${rect.left}px`;
        ghostcard.style.top = `${rect.top}px`;
        ghostcard.style.opacity = '0.9';
        ghostcard.style.boxShadow = '0 15px 30px rgba(0,0,0,0.2)';
        ghostcard.style.margin = '0';
        ghostcard.style.transition = 'none';

        document.body.appendChild(ghostcard);

        draggedcard.style.opacity = '0.2';
        document.body.style.userSelect = 'none';

        document.addEventListener('pointermove', onpointermove);
        document.addEventListener('pointerup', onpointerup);
    });
};

const saveneworder = (cmid, grid) => {
    const currentcards = grid.querySelectorAll('.clickablebox-card-wrapper');
    const itemids = Array.from(currentcards).map(card => card.dataset.itemid);

    const formdata = new FormData();
    formdata.append('cmid', cmid);
    formdata.append('sesskey', M.cfg.sesskey);
    formdata.append('itemids', JSON.stringify(itemids));

    fetch(M.cfg.wwwroot + '/mod/clickableboxes/ajax_reorder.php', {
        method: 'POST',
        body: formdata
    }).then(response => {
        if (!response.ok) {
            throw new Error('Failed to save the new order.');
        }
    }).catch(error => {
        Notification.exception(error);
    });
};

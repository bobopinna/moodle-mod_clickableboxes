/**
 * Dynamically adds custom actions to the activity three-dots menu.
 *
 * @module     mod_clickableboxes/courseactions
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const registeredModules = new Map();
let listenerBound = false;

const createMenuItem = (action) => {
    const link = document.createElement('a');
    link.href = action.url;
    link.className = `dropdown-item menu-action clickableboxes-custom-action ${action.classname}`;
    link.setAttribute('role', 'menuitem');

    const icon = document.createElement('i');
    icon.className = `icon fa ${action.icon} fa-fw`;
    icon.setAttribute('aria-hidden', 'true');

    const text = document.createElement('span');
    text.className = 'menu-action-text';
    text.textContent = action.label;

    link.appendChild(icon);
    link.appendChild(document.createTextNode(' '));
    link.appendChild(text);

    return link;
};

const injectMenuItems = (cmid) => {
    const actions = registeredModules.get(String(cmid));
    if (!actions || !actions.length) {
        return;
    }

    const moduleEl = document.getElementById(`module-${cmid}`);
    if (!moduleEl) {
        return;
    }

    const menu = moduleEl.querySelector('.cm_action_menu .dropdown-menu, .action-menu .dropdown-menu');
    if (!menu || menu.querySelector('.clickableboxes-custom-action')) {
        return;
    }

    let referenceNode = menu.querySelector('.editing_update');

    actions.forEach((action) => {
        const link = createMenuItem(action);
        if (referenceNode && referenceNode.parentNode === menu) {
            referenceNode.insertAdjacentElement('afterend', link);
        } else {
            menu.prepend(link);
        }
        referenceNode = link;
    });
};

export const init = (cmid, actions) => {
    registeredModules.set(String(cmid), actions);

    injectMenuItems(cmid);

    if (!listenerBound) {
        listenerBound = true;
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('.cm_action_menu .dropdown-toggle, .action-menu .dropdown-toggle');
            if (!trigger) {
                return;
            }
            const moduleEl = trigger.closest('li.activity[id^="module-"]');
            if (!moduleEl) {
                return;
            }
            const id = moduleEl.id.replace('module-', '');
            injectMenuItems(id);
        });
    }
};

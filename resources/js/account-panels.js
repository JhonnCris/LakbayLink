const bell = document.querySelector('[data-notification-bell]');
const panels = [...document.querySelectorAll('[data-flyout]')];

function close(root, restore = false) {
    const trigger = root.firstElementChild;
    if (trigger.getAttribute('aria-expanded') !== 'true') return;
    root.lastElementChild.hidden = true;
    trigger.setAttribute('aria-expanded','false');
    if (restore) trigger.focus();
}

async function loadInbox(target) {
    target.innerHTML = '<p role="status" class="p-4">Loading notifications…</p>';
    try {
        const response = await fetch(bell.dataset.inboxUrl + '?panel=1', {cache:'no-store',redirect:'error'});
        if (!response.ok || response.headers.get('X-Inbox-Account') !== bell.dataset.notificationBell) throw Error();
        target.innerHTML = await response.text();
        window.dispatchEvent(new Event('inbox-changed'));
    } catch {
        target.innerHTML = '<p role="alert" class="p-4">Could not load notifications. <button class="underline" data-retry>Retry</button></p>';
    }
}

for (const root of panels) {
    const trigger = root.firstElementChild;
    const panel = root.lastElementChild;
    trigger.addEventListener('click', event => {
        if (event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        if (!panel.hidden) return close(root,true);
        panels.forEach(other => close(other));
        panel.hidden = false;
        trigger.setAttribute('aria-expanded','true');
        panel.querySelector('[data-dismiss]').focus({preventScroll:true});
        if (trigger === bell) loadInbox(panel.querySelector('[data-content]'));
    });
    root.addEventListener('keydown', event => {
        if (event.key === 'Escape') close(root,true);
    });
    panel.querySelector('[data-dismiss]').addEventListener('click', () => close(root,true));
    window.addEventListener('close-panels', () => close(root));
    window.addEventListener('pagehide', () => close(root));
    for (const type of ['focusin','click']) document.addEventListener(type, event => {
        if (!root.contains(event.target)) close(root);
    });
}

// Old bookmarks and device notifications still open the header inbox.
if (bell && location.hash === '#notifications') {
    history.replaceState(history.state, '', location.pathname + location.search);
    bell.click();
}

function filterInbox(inbox, filter) {
    const unread = filter.dataset.filter === 'unread';
    inbox.querySelectorAll('[data-filter]').forEach(b => b.setAttribute('aria-pressed',String(b === filter)));
    inbox.querySelectorAll('[data-unread]').forEach(row => row.hidden = unread && row.dataset.unread !== '1');
    inbox.querySelectorAll('[data-period]').forEach(group => group.hidden = !group.querySelector('[data-unread]:not([hidden])'));
    const empty = inbox.querySelector('[data-empty]');
    empty.hidden = !!inbox.querySelector('[data-unread]:not([hidden])');
    empty.textContent = unread ? 'You’re all caught up.' : 'No recent notifications.';
}

document.addEventListener('click', event => {
    const filter = event.target.closest('[data-filter]');
    if (filter?.closest('[data-inbox]')) filterInbox(filter.closest('[data-inbox]'),filter);
    const retry = event.target.closest('#notice-panel [data-retry]');
    if (retry) {
        retry.closest('[data-flyout]').querySelector('[data-dismiss]').focus({preventScroll:true});
        loadInbox(retry.closest('[data-content]'));
    }
});

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('[data-read]')) return;
    event.preventDefault();
    const inbox = form.closest('[data-inbox]');
    const message = inbox.querySelector('[data-result]');
    if (inbox.ariaBusy === 'true') return;
    inbox.ariaBusy = 'true';
    message.textContent = 'Updating…';
    inbox.querySelectorAll('[data-read] button').forEach(b => b.disabled = true);
    try {
        const id = form.elements.notice?.value;
        const result = await fetch(form.action,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},redirect:'error'});
        if (result.status !== 204) throw Error();
        for (const list of document.querySelectorAll('[data-inbox]')) {
            list.querySelectorAll('[data-unread="1"]').forEach(row => {
                if (id && row.querySelector('input[name=notice]')?.value !== id) return;
                row.dataset.unread = '0';
                row.querySelector('form')?.remove();
            });
            filterInbox(list,list.querySelector('[aria-pressed=true]'));
            list.querySelector('.ll-filters button[type=submit], .ll-filters form button').disabled = !list.querySelector('[data-unread="1"]');
        }
        message.textContent = id ? 'Marked as read.' : 'All marked as read.';
        inbox.querySelector('[aria-pressed=true]').focus({preventScroll:true});
        window.dispatchEvent(new Event('inbox-changed'));
    } catch {
        message.textContent = 'Could not update notifications. Please try again.';
    } finally {
        inbox.ariaBusy = 'false';
        inbox.querySelectorAll('[data-read] button').forEach(b => b.disabled = !inbox.querySelector('[data-unread="1"]'));
    }
});

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!form.matches('[data-remove-place]')) return;
    event.preventDefault();
    const button = form.querySelector('button');
    if (button.disabled) return;
    const status = document.querySelector('[data-place-result]');
    button.disabled = true;
    button.textContent = 'Removing…';
    try {
        const response = await fetch(form.action, {method:'POST',body:new FormData(form),headers:{Accept:'application/json'},redirect:'error'});
        if (!response.ok || !(await response.json()).removed) throw Error();
        form.closest('article').remove();
        status.textContent = 'Place removed.';
        const next = document.querySelector('.ll-results article:not([style*="display: none"]) a');
        if (!document.querySelector('.ll-results article')) location.reload();
        else (next ?? document.querySelector('.ll-input')).focus({preventScroll:true});
    } catch {
        status.textContent = 'Removal was not confirmed. Please retry.';
        button.textContent = 'Remove';
        button.disabled = false;
    }
});

// Native page submissions retain the original submitter and its value.
window.addEventListener('submit', event => {
    const form = event.target;
    const button = event.submitter;
    if (!button || event.defaultPrevented || form.target || form.method !== 'post' ||
        form.matches('[data-read], [data-remove-place]') || form.closest('[x-data="circles"]')) return;
    if (form.dataset.submitting) {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = 'true';
    button.setAttribute('aria-busy','true');
    button.setAttribute('aria-disabled','true');
    const reset = () => {
        delete form.dataset.submitting;
        button.removeAttribute('aria-busy');
        button.removeAttribute('aria-disabled');
    };
    window.addEventListener('pageshow',reset,{once:true});
    setTimeout(reset,15000);
});

// Supply Laravel's CSRF token to existing same-origin forms and AJAX controls.
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
const originalFetch = window.fetch.bind(window);
window.fetch = (input, options = {}) => {
    const request = new Request(input, options);
    if (new URL(request.url).origin === location.origin && request.method !== 'GET') {
        request.headers.set('X-CSRF-TOKEN', csrfToken);
    }
    return originalFetch(request);
};
document.addEventListener('submit', event => {
    const form = event.target;
    if (form.method === 'post' && new URL(form.action).origin === location.origin && !form.elements._token) {
        const token = document.createElement('input');
        Object.assign(token, {type:'hidden', name:'_token', value:csrfToken});
        form.appendChild(token);
    }
}, true);

window.toggleSidebar = () => document.querySelector('.admin-sidebar')?.classList.toggle('active');

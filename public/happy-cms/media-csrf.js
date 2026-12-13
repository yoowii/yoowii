/* Scope the session token to Happy CMS media mutations, including Dropzone chunks.
 * This works whether the supplier initialized its Axios interceptor or reused an existing Axios. */
(() => {
    const xhr = window.XMLHttpRequest;
    if (!xhr || xhr.prototype.__yoowiiMediaCsrf) return;
    const paths = new Set(JSON.parse(document.currentScript.dataset.mediaPaths));
    const open = xhr.prototype.open;
    const send = xhr.prototype.send;
    const setHeader = xhr.prototype.setRequestHeader;
    xhr.prototype.open = function (method, url, ...args) {
        const target = new URL(url, window.location.href);
        this.__yoowiiMediaMutation = method.toUpperCase() === 'POST' && target.origin === window.location.origin && paths.has(target.pathname);
        this.__yoowiiMediaCsrfHeader = false;
        return open.call(this, method, url, ...args);
    };
    xhr.prototype.setRequestHeader = function (name, value) {
        if (name.toLowerCase() === 'x-csrf-token') this.__yoowiiMediaCsrfHeader = true;
        return setHeader.call(this, name, value);
    };
    xhr.prototype.send = function (...args) {
        const token = document.querySelector('meta[name="yoowii-media-csrf-token"]')?.content;
        if (this.__yoowiiMediaMutation && !this.__yoowiiMediaCsrfHeader && token) {
            setHeader.call(this, 'X-CSRF-Token', token);
        }
        return send.apply(this, args);
    };
    xhr.prototype.__yoowiiMediaCsrf = true;
})();

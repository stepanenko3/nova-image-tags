// Loads the built field (dist/js/field.js) with real Vue 3 and the real laravel-nova-ui (Nova 5's
// LaravelNovaUi global). Nova's mixins, layout components and form-text-field are small stand-ins
// that behave like Nova's (the FormField mixin calls setInitialValue() and sets field.fill on mount).
// Fails on any Vue warning or error. Run: npm run build && npm test
const { JSDOM } = require("jsdom");
const fs = require("fs");
const path = require("path");
const vm = require("vm");
const assert = require("assert");

const dom = new JSDOM('<!doctype html><div id="app"></div>', { url: "https://nova.test/nova/resources/rooms/1/edit", pretendToBeVisual: true, runScripts: "outside-only" });
const win = dom.window;
global.window = win;
for (const key of ["document", "navigator", "Element", "SVGElement", "HTMLElement", "Node", "FormData"]) global[key] = win[key];
const Vue = require("vue");
const LaravelNovaUi = require("laravel-nova-ui");
const heroicons = require("@heroicons/vue/24/outline");

const badIcons = [];
const RealIcon = LaravelNovaUi.Icon;
const Icon = { ...RealIcon, setup(props, ctx) {
    if (!heroicons[props.name.replace(/(^|-)([a-z0-9])/g, (_, __, c) => c.toUpperCase()) + "Icon"]) badIcons.push(props.name);
    return RealIcon.setup(props, ctx);
} };

// Images: anything with "missing" in the URL fails to load. The picture is 200 x 100 px.
win.Image = class { set src(url) { setTimeout(() => (url.includes("missing") ? this.onerror() : this.onload())); } };
win.HTMLElement.prototype.getBoundingClientRect = () => ({ left: 0, top: 0, width: 200, height: 100 });

class Errors {
    constructor(errors = {}) { this.errors = errors; }
    all() { return this.errors; }
    has(key) { return key in this.errors; }
    first(key) { return this.errors[key]?.[0]; }
}
const FormField = {
    props: ["field", "resourceName", "resourceId", "showHelpText", "uniqueId"],
    data: () => ({ value: "" }),
    computed: { currentField() { return this.field; }, fieldAttribute() { return this.field.attribute; } },
    mounted() { this.setInitialValue(); this.field.fill = this.fill; },
    methods: {
        setInitialValue() { this.value = this.field.value ?? ""; },
        fill(formData) { formData.append(this.fieldAttribute, String(this.value ?? "")); },
    },
};
const LaravelNova = {
    Errors,
    DependentFormField: FormField,
    HandlesValidationErrors: { props: { errors: { default: () => new Errors() } } },
};

const listeners = {};
const callbacks = [];
const Nova = {
    booting: (cb) => callbacks.push(cb),
    config: () => null,
    $on: (event, cb) => (listeners[event] = [...(listeners[event] || []), cb]),
    $off: (event, cb) => (listeners[event] = (listeners[event] || []).filter((l) => l !== cb)),
    $emit: (event, ...args) => (listeners[event] || []).forEach((cb) => cb(...args)),
};
Object.assign(win, { Vue, LaravelNova, LaravelNovaUi: { ...LaravelNovaUi, Icon }, Nova });
vm.runInContext(fs.readFileSync(path.join(__dirname, "../../dist/js/field.js"), "utf8"), dom.getInternalVMContext());
global.Nova = Nova;

const settle = async () => { for (let i = 0; i < 10; i++) { await new Promise((r) => setTimeout(r, 0)); await Vue.nextTick(); } };

async function mount(name, props) {
    const problems = [];
    const host = win.document.createElement("div");
    win.document.body.appendChild(host);
    let instance;
    const app = Vue.createApp({ render: () => Vue.h(Vue.resolveComponent(name), { ...props, ref: (r) => (instance = r) }) });
    callbacks.forEach((cb) => cb(app, {}));
    app.component("DefaultField", { props: ["field", "errors", "showHelpText"], template: "<div><slot name='field' /></div>" });
    app.component("PanelItem", { props: ["index", "field"], template: "<div><slot name='value' /></div>" });
    app.component("Loader", { template: "<span class='loader' />" });
    // Nova's text field: an input, and the first error for its validationKey.
    app.component("form-text-field", {
        mixins: [FormField],
        props: ["errors"],
        template: `<div><input :id="field.attribute" :value="value" @input="value = $event.target.value" />
            <p v-if="errors && errors.has(field.validationKey)" class="error">{{ errors.first(field.validationKey) }}</p></div>`,
    });
    app.config.globalProperties.__ = (s) => s;
    app.config.warnHandler = (msg) => problems.push(msg);
    app.config.errorHandler = (err) => problems.push(String(err && err.stack));
    const unmount = () => app.unmount();
    app.mount(host);
    await settle();
    return { host, problems, instance: () => instance, unmount };
}

const text = (attribute, value = null) => ({ component: "text-field", attribute, name: attribute.toUpperCase(), value });
const row = (x, y, title) => ({ fields: [text("x", x), text("y", y), text("title", title)] });
const field = (extra = {}) => ({
    component: "nova-image-tags", attribute: "tags", name: "Tags", image: "/storage/room.jpg", canAddRows: true, canDeleteRows: true,
    fields: [text("x"), text("y"), text("title")], rows: [row("10", "20", "Lamp"), row("50", "60", "Sofa")], ...extra,
});
const values = (host) => [...host.querySelectorAll("input")].map((i) => i.value);
const tagPositions = (host) => [...host.querySelectorAll(".picture-tag")].map((t) => `${t.style.left},${t.style.top}`);
const fillJson = (instance) => { const fd = new win.FormData(); instance.fill(fd); return JSON.parse(fd.get("tags")); };

(async () => {
    const form = await mount("form-nova-image-tags", { field: Vue.reactive(field()), resourceName: "rooms", resourceId: 1 });
    assert.ok(form.host.querySelector("img"), "the image is shown");
    assert.deepStrictEqual(tagPositions(form.host), ["10%,20%", "50%,60%"]);
    assert.deepStrictEqual(values(form.host), ["10", "20", "Lamp", "50", "60", "Sofa"]);

    // A click on the image adds a tag there (in percent).
    form.host.querySelector("img").dispatchEvent(new win.MouseEvent("click", { clientX: 50, clientY: 25, bubbles: true }));
    await settle();
    assert.deepStrictEqual(tagPositions(form.host), ["10%,20%", "50%,60%", "25%,25%"]);
    form.host.querySelectorAll("input")[8].value = "Rug";
    form.host.querySelectorAll("input")[8].dispatchEvent(new win.Event("input"));

    // Remove the first tag (trash icon), then add one: no duplicate keys, positions renumbered.
    form.host.querySelector(".text-danger-500").dispatchEvent(new win.MouseEvent("click", { bubbles: true }));
    await settle();
    form.host.querySelector("img").dispatchEvent(new win.MouseEvent("click", { clientX: 100, clientY: 50, bubbles: true }));
    await settle();
    assert.deepStrictEqual([...form.host.querySelectorAll("input")].filter((i) => i.id.includes("---x---")).map((i) => i.id), ["tags---x---0", "tags---x---1", "tags---x---2"]);
    assert.deepStrictEqual(fillJson(form.instance()), [
        { x: 50, y: 60, title: "Sofa" }, { x: 25, y: 25, title: "Rug" }, { x: 50, y: 50, title: "" },
    ]);
    assert.deepStrictEqual(form.problems, [], "form: no Vue warnings or errors:\n" + form.problems.join("\n"));
    form.unmount();
    assert.deepStrictEqual(Object.values(listeners).flat(), [], "Nova event listeners are removed on unmount");

    // Validation errors (tags.1.x) go to the field of the second row.
    const withErrors = await mount("form-nova-image-tags", { field: Vue.reactive(field()), errors: new Errors({ "tags.1.x": ["X must be between 0 and 100."] }) });
    const errors = [...withErrors.host.querySelectorAll(".error")];
    assert.strictEqual(errors.length, 1);
    assert.strictEqual(errors[0].previousElementSibling.id, "tags---x---1");
    assert.deepStrictEqual(withErrors.problems, []);

    // minRows: rows are added on mount (they were replaced by the stored rows before).
    const min = await mount("form-nova-image-tags", { field: Vue.reactive(field({ rows: [], minRows: 2 })) });
    assert.strictEqual(min.host.querySelectorAll(".picture-tag").length, 2);
    assert.deepStrictEqual(min.problems, []);

    // An image that does not load: a message, and no crash.
    const missing = await mount("form-nova-image-tags", { field: Vue.reactive(field({ image: "/storage/missing.jpg" })) });
    assert.match(missing.host.textContent, /The image could not be loaded\./);
    // A new resource has no image yet: a hint, not the error.
    const none = await mount("form-nova-image-tags", { field: Vue.reactive(field({ image: null })) });
    assert.match(none.host.textContent, /Add the image first/);
    assert.doesNotMatch(none.host.textContent, /could not be loaded/);
    assert.ok(!missing.host.querySelector(".loader"), "loading finished");
    assert.deepStrictEqual(missing.problems, []);

    const detail = await mount("detail-nova-image-tags", { field: field(), index: 0 });
    assert.deepStrictEqual(tagPositions(detail.host), ["10%,20%", "50%,60%"]);
    assert.deepStrictEqual(detail.problems, []);

    // Index: the number of tags (it was the length of the stored JSON string).
    const index = await mount("index-nova-image-tags", { field: field({ value: '[{"x":10,"y":20},{"x":50,"y":60}]' }), resourceName: "rooms" });
    assert.strictEqual(index.host.textContent.trim(), "2");
    assert.deepStrictEqual(index.problems, []);

    assert.deepStrictEqual([...new Set(badIcons)], [], "Heroicons v2 names");
    console.log("ok - form (click to add, delete, renumber, fill, errors, minRows, missing image), detail and index");
    process.exit(0);
})().catch((e) => { console.error(e); process.exit(1); });

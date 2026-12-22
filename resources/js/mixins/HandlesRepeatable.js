export default {
    data() {
        return {
            rows: [],
            activeLocales: {},
            nextRowKey: 0,
            localeListeners: [],
        };
    },

    // Rows exist before the FormField mixin's mounted() calls setInitialValue() (minRows):
    // set in mounted(), they replaced the rows added for minRows.
    created() {
        this.rows = (this.field.rows || []).map((row, rowIndex) => this.copyFields(row.fields, rowIndex));
    },

    mounted() {

        // Listen to active locales (nova-translatable support)
        if (this.fields) {
            this.fields.forEach((field, i) => {
                this.activeLocales[i] = void 0;

                const id = field.component === 'translatable-field'
                    ? `sr-${this.field.attribute}-${field.originalAttribute}`
                    : void 0;

                const listener = locale => {
                    this.activeLocales = {
                        ...this.activeLocales,
                        [i]: locale,
                    };
                };

                for (const eventName of new Set([this.getAllLocalesEventName(id), this.getAllLocalesEventName(void 0)])) {
                    Nova.$on(eventName, listener);
                    this.localeListeners.push([eventName, listener]);
                }
            });
        }
    },

    beforeUnmount() {
        this.localeListeners.forEach(([eventName, listener]) => Nova.$off(eventName, listener));
    },

    methods: {
        setInitialValue() {
            // Initialize minimum amount of rows
            if (this.field.minRows && !isNaN(this.field.minRows)) {
                while (this.rows.length < this.field.minRows) this.addRow();
            }
        },

        copyFields(fields, rowIndex = void 0) {
            if (rowIndex === void 0) rowIndex = this.rows.length;

            // A key that stays with the row (v-for), apart from its position.
            const rowKey = this.nextRowKey++;

            // Return an array of fields with unique attribute
            return fields.map(field => {
                const uniqueAttribute = `${this.field.attribute}---${field.attribute}---${rowIndex}`;

                let formattedLocales = null;
                if (field.component === 'translatable-field') {
                    formattedLocales = this.getFieldLocales(field);
                }

                return {
                    ...field,
                    rowKey,
                    originalAttribute: field.attribute,
                    validationKey: uniqueAttribute,
                    attribute: uniqueAttribute,
                    formattedLocales,
                };
            });
        },

        // Attributes carry the row position, which validation errors refer to (tags.1.x):
        // after a row is removed, the rows below move up.
        reindexRows() {
            this.rows.forEach((row, rowIndex) => {
                row.forEach(field => {
                    const uniqueAttribute = `${this.field.attribute}---${field.originalAttribute}---${rowIndex}`;

                    field.attribute = uniqueAttribute;
                    field.validationKey = uniqueAttribute;
                });
            });
        },

        getFieldLocales(field) {
            let localeKeys = Object.keys(field.translatable.locales);

            if (field.translatable.prioritize_nova_locale) {
                localeKeys = localeKeys.sort((a, b) => {
                    if (a === Nova.config.locale && b !== Nova.config.locale) return -1;
                    if (a !== Nova.config.locale && b === Nova.config.locale) return 1;
                    return 0;
                });
            }

            return localeKeys.map(key => ({ key, name: field.translatable.locales[key] }));
        },

        setAllLocales(uniqueId, newLocale) {
            Nova.$emit(this.getAllLocalesEventName(uniqueId), newLocale);
        },

        setActiveLocale(newLocale) {
            this.activeLocale = newLocale;
        },

        getAllLocalesEventName(uniqueId) {
            const id = uniqueId ?? void 0;
            return id !== void 0 ? `nova-translatable-${id}@setAllLocale` : 'nova-translatable@setAllLocale';
        },

        getUniqueId(field, rowField) {
            const rAttribute = rowField.originalAttribute || rowField.attribute;
            return rowField.component === 'translatable-field' ? `sr-${field.attribute}-${rAttribute}` : void 0;
        },
    },

    computed: {
        fields() {
            return (this.rows[0] || []).filter(field => field.component !== 'hidden-field');
        },
    },
};

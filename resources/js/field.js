import IndexField from './components/IndexField.vue'
import DetailField from './components/DetailField.vue'
import FormField from './components/FormField.vue'

Nova.booting((app, store) => {
  app.component('index-nova-image-tags', IndexField)
  app.component('detail-nova-image-tags', DetailField)
  app.component('form-nova-image-tags', FormField)
})

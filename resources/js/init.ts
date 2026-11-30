import { defineComponent, h } from 'vue'
import { createDesignApi } from './api'
import en from './messages-en.json'
import es from './messages-es.json'
import InvoiceDesignsPage from './pages/InvoiceDesignsPage.vue'

window.InvoiceShelf.booting((app, _router, extensions) => {
  extensions.addMessages({
    en: { invoice_designs: en },
    es: { invoice_designs: es },
  })

  const api = createDesignApi(extensions.client)
  const meta = { title: 'Invoice Designs', isSuperAdmin: true, usesAdminBootstrap: true }
  extensions.registerPage({
    id: 'designs',
    module: 'invoice-designs',
    path: 'designs',
    component: defineComponent({
      setup: () => () => h(InvoiceDesignsPage, { api, translate: app.config.globalProperties.$t }),
    }),
    meta,
  })

  extensions.registerAdminSettingsNavigation({
    id: 'invoice-designs.settings',
    title: 'invoice_designs.menu_title',
    icon: 'DocumentDuplicateIcon',
    to: { name: 'extension.page.invoice-designs.designs' },
  })
})

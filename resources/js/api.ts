import type { AxiosInstance } from 'axios'

const ENDPOINT = '/api/v1/super-admin/invoice-designs'

export type InvoiceDesignBase = 'invoice1' | 'invoice2' | 'invoice3' | 'meridian' | 'linen' | 'ledger'
export type InvoiceDesignAlignment = 'left' | 'center' | 'right'
export type InvoiceHeaderContent = 'preset' | 'logo' | 'invoice' | 'company'
export interface InvoiceDesign {
  title: string
  base: InvoiceDesignBase
  header_content?: InvoiceHeaderContent
  header_background: string
  header_text: string
  use_logo_color?: boolean
  apply_text_color_to_sections?: boolean
  logo_alignment: InvoiceDesignAlignment
  logo_height: number
}

export interface InvoiceDesignRevision {
  name: string
  family: string
  revision: number
  design: Omit<InvoiceDesign, 'header_background' | 'header_text'> &
    Partial<Pick<InvoiceDesign, 'header_background' | 'header_text'>> & { accent?: string }
}

export interface InvoiceDesignCatalog {
  templates: { name: string; label?: string; path: string; thumbnail?: string | null }[]
  bases: Record<string, Pick<InvoiceDesign, 'header_background' | 'header_text' | 'logo_alignment'> & { label?: string }>
  revisions: InvoiceDesignRevision[]
  default: string | null
}

export function createDesignApi(client: AxiosInstance) {
  return {
    async getInvoiceDesigns(): Promise<InvoiceDesignCatalog> {
      const { data } = await client.get(ENDPOINT)
      return data
    },

    async publishInvoiceDesign(design: InvoiceDesign, source: string | null): Promise<InvoiceDesignRevision> {
      const { data } = await client.post(ENDPOINT, { ...design, source })
      return data
    },

    async deleteInvoiceDesign(name: string): Promise<void> {
      await client.delete(`${ENDPOINT}/${encodeURIComponent(name)}`)
    },

    async setDefaultInvoiceDesign(name: string | null): Promise<void> {
      await client.put(`${ENDPOINT}/default`, { name })
    },

    async previewInvoiceDesign(payload: InvoiceDesign | { template: string }, signal?: AbortSignal) {
      const { data, headers } = await client.post(`${ENDPOINT}/preview`, payload, {
        responseType: 'blob',
        signal,
      })
      return {
        pdf: data as Blob,
        logoColor: (headers['x-invoice-logo-color'] as string | undefined) || null,
        lowContrast: headers['x-invoice-low-contrast'] === '1',
      }
    },
  }
}

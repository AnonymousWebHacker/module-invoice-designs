import type { AxiosInstance } from 'axios'

const ENDPOINT = '/api/v1/super-admin/invoice-designs'

export type InvoiceDesignBase = 'invoice1' | 'invoice2' | 'invoice3' | 'meridian' | 'linen' | 'ledger'
export type InvoiceDesignAlignment = 'left' | 'center' | 'right'
export interface InvoiceDesign {
  title: string
  base: InvoiceDesignBase
  header_background: string
  header_text: string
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
  templates: { name: string; label?: string; path: string }[]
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

    async previewInvoiceDesign(payload: InvoiceDesign | { template: string }, signal?: AbortSignal): Promise<Blob> {
      const { data } = await client.post(`${ENDPOINT}/preview`, payload, {
        responseType: 'blob',
        signal,
      })
      return data
    },

    async getInvoiceDesignThumbnail(template: string): Promise<string> {
      const { data } = await client.post<string>(
        `${ENDPOINT}/preview`,
        { template, format: 'thumbnail' },
        { responseType: 'text' },
      )
      return data
    },
  }
}

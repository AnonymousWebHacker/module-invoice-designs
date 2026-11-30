<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import type {
  InvoiceDesign,
  InvoiceDesignBase,
  InvoiceDesignCatalog,
  createDesignApi,
} from '../api'

const props = defineProps<{
  api: ReturnType<typeof createDesignApi>
  translate: (key: string, args?: Record<string, unknown>) => string
}>()
const t = (key: string, args?: Record<string, unknown>) => props.translate(key, args)
const deleting = ref<{ name: string; title: string } | null>(null)

const alignments = ['left', 'center', 'right'] as const
const colorFields = ['header_background', 'header_text'] as const
const catalog = ref<InvoiceDesignCatalog | null>(null)

function newDesign(base: InvoiceDesignBase = 'invoice1'): InvoiceDesign {
  const preset = catalog.value?.bases[base]

  return {
    title: '',
    base,
    header_background: preset?.header_background ?? '#ffffff',
    header_text: preset?.header_text ?? '#111827',
    logo_alignment: preset?.logo_alignment ?? 'center',
    logo_height: 50,
  }
}

const draft = ref(newDesign())
const thumbnails = ref<Record<string, string>>({})
const source = ref<string | null>(null)
const selected = ref('')
const previewPages = ref<string[]>([])
const busy = ref(false)
const error = ref(false)
const published = ref(false)
const removed = ref(false)
const editing = ref(false)
const viewing = ref(false)
const previewLoading = ref(false)
const previewFailed = ref(false)
let mounted = true

const revision = computed(() =>
  catalog.value?.revisions.find((item) => item.name === selected.value),
)

const isDefault = computed(() =>
  Boolean(selected.value && catalog.value?.default === (revision.value?.family ?? selected.value)),
)

function clearPreview(): void {
  for (const url of previewPages.value) URL.revokeObjectURL(url)
  previewPages.value = []
}

const latestRevisions = computed(() => {
  const designs = new Map<string, NonNullable<typeof catalog.value>['revisions'][number]>()
  for (const item of catalog.value?.revisions ?? []) {
    if (!designs.has(item.family)) designs.set(item.family, item)
  }
  return [...designs.values()]
})

const galleryGroups = computed(() => {
  const revisions = new Set((catalog.value?.revisions ?? []).map((item) => item.name))
  const templateCards = new Map(catalog.value?.templates.map((item) => [item.name, item]))
  return [
    {
      title: 'originals',
      items: [...templateCards.values()].filter((item) => !revisions.has(item.name)),
    },
    {
      title: 'custom',
      items: latestRevisions.value.map((item) => ({
        name: item.name,
        label: item.design.title,
        path: '',
      })),
    },
  ]
})

function chooseTemplate(name: string): void {
  selected.value = name
  closePreview()
  published.value = false
  removed.value = false
  error.value = false
}

function openEditor(name: string): void {
  chooseTemplate(name)
  const current = revision.value
  source.value = current?.name ?? null
  const base = catalog.value?.bases[name] ? name as InvoiceDesignBase : undefined
  if (current) {
    const design = current.design
    const defaults = newDesign(design.base)
    draft.value = {
      title: design.title,
      base: design.base,
      header_background: design.header_background ?? design.accent ?? defaults.header_background,
      header_text: design.header_text ?? defaults.header_text,
      logo_alignment: design.logo_alignment,
      logo_height: design.logo_height,
    }
  } else {
    draft.value = newDesign(base)
  }

  editing.value = true
}

async function removeTemplate(): Promise<void> {
  const name = deleting.value?.name
  if (!name) return

  deleting.value = null
  await execute(async () => {
    await props.api.deleteInvoiceDesign(name)
    if (selected.value === name) chooseTemplate('')
    await refreshCatalog()
    published.value = false
    removed.value = true
  })
}

async function execute(action: () => Promise<void>): Promise<void> {
  busy.value = true
  error.value = false
  try {
    await action()
  } catch {
    error.value = true
  } finally {
    busy.value = false
  }
}

async function refreshCatalog(): Promise<void> {
  const result = await props.api.getInvoiceDesigns()
  catalog.value = result

  for (const revision of latestRevisions.value) {
    if (thumbnails.value[revision.name]) continue
    void props.api.getInvoiceDesignThumbnail(revision.name)
      .then((html) => {
        if (mounted) thumbnails.value[revision.name] = html
      })
      .catch(() => {
        // The card still offers the full PDF preview if a thumbnail failed.
      })
  }
}

function closePreview(): void {
  if (busy.value && editing.value) return
  editing.value = false
  viewing.value = false
  clearPreview()
}

const previewPayload = computed<InvoiceDesign | { template: string } | null>(() => {
  if (viewing.value) return { template: selected.value }
  if (!editing.value) return null

  const { base, header_background, header_text, logo_alignment, logo_height } = draft.value
  if (!Number.isInteger(logo_height) || logo_height < 24 || logo_height > 100) return null

  return {
    title: t('invoice_designs.new'),
    base,
    header_background,
    header_text,
    logo_alignment,
    logo_height,
  }
})

async function renderPreview(pdf: Blob, signal: AbortSignal): Promise<Blob[]> {
  const { getDocument, GlobalWorkerOptions } = await import('pdfjs-dist')
  GlobalWorkerOptions.workerSrc = '/modules/invoice-designs/pdf.worker.js'
  const data = await pdf.arrayBuffer()
  if (signal.aborted) return []

  const task = getDocument({ data })
  const pages: Blob[] = []

  try {
    const document = await task.promise
    for (let number = 1; number <= document.numPages && !signal.aborted; number++) {
      const page = await document.getPage(number)
      const viewport = page.getViewport({ scale: 1.5 })
      const canvas = window.document.createElement('canvas')
      canvas.width = Math.ceil(viewport.width)
      canvas.height = Math.ceil(viewport.height)
      await page.render({ canvas, viewport }).promise
      const image = await new Promise<Blob | null>((resolve) => canvas.toBlob(resolve))
      if (!image) throw new Error('Could not draw PDF page')
      pages.push(image)
    }
  } finally {
    await task.destroy()
  }

  return pages
}

watch(previewPayload, (payload, previous, onCleanup) => {
  previewLoading.value = payload !== null
  previewFailed.value = false
  if (!payload) return

  const abort = new AbortController()
  const timer = window.setTimeout(async () => {
    try {
      const pdf = await props.api.previewInvoiceDesign(payload, abort.signal)
      const pages = await renderPreview(pdf, abort.signal)
      if (abort.signal.aborted) return

      clearPreview()
      previewPages.value = pages.map((page) => URL.createObjectURL(page))
    } catch {
      if (!abort.signal.aborted) previewFailed.value = true
    } finally {
      if (!abort.signal.aborted) previewLoading.value = false
    }
  }, previous ? 300 : 0)

  onCleanup(() => {
    window.clearTimeout(timer)
    abort.abort()
  })
})

function setDefault(name: string | null): void {
  void execute(async () => {
    await props.api.setDefaultInvoiceDesign(name)
    await refreshCatalog()
  })
}

function publish(): void {
  void execute(async () => {
    const result = await props.api.publishInvoiceDesign(draft.value, source.value)
    editing.value = false
    await refreshCatalog()
    chooseTemplate(result.name)
    published.value = true
  })
}

onMounted(() => execute(refreshCatalog))
onUnmounted(() => {
  mounted = false
  clearPreview()
})
</script>

<template>
  <section class="invoice-design-page rounded-lg border border-border bg-surface p-6">
    <h1 class="text-xl font-semibold text-heading">{{ $t('invoice_designs.title') }}</h1>
    <p class="mt-2 text-sm text-muted">{{ $t('invoice_designs.description') }}</p>
    <div class="mt-8 space-y-8" :aria-busy="busy">
      <p v-if="error && !editing" role="alert" class="text-sm text-danger">
        {{ $t('invoice_designs.error') }}
      </p>
      <BaseButton v-if="error && !catalog" type="button" variant="gray" @click="execute(refreshCatalog)">
        {{ $t('invoice_designs.retry') }}
      </BaseButton>
      <p v-if="published" role="status" class="text-sm text-heading">
        {{ $t('invoice_designs.published') }}
      </p>

      <p v-if="removed" role="status" class="text-sm text-heading">
        {{ $t('invoice_designs.deleted') }}
      </p>

      <template v-if="catalog">
        <section v-for="group in galleryGroups" :key="group.title" class="space-y-3">
          <h3 class="text-sm font-medium text-heading">
            {{ $t('invoice_designs.' + group.title) }}
          </h3>
          <p v-if="!group.items.length" class="text-sm text-muted">
            {{ $t('invoice_designs.empty_custom') }}
          </p>
          <div v-else class="invoice-design-grid">
            <div
              v-for="item in group.items"
              :key="item.name"
              class="relative min-w-0 overflow-hidden rounded-lg border bg-surface focus-within:ring-2 focus-within:ring-primary-500"
              :class="selected === item.name ? 'border-primary-500 ring-1 ring-primary-500' : 'border-border'"
            >
              <span class="template-thumbnail block overflow-hidden bg-surface-muted">
                <img v-if="item.path" :src="item.path" alt="" class="h-full w-full object-contain">
                <iframe
                  v-else-if="thumbnails[item.name]"
                  :srcdoc="thumbnails[item.name]"
                  :title="item.label ?? item.name"
                  sandbox=""
                  tabindex="-1"
                  aria-hidden="true"
                />
                <span v-else class="grid h-full place-items-center">
                  <BaseIcon name="DocumentTextIcon" class="h-8 w-8 text-muted" aria-hidden="true" />
                </span>
              </span>
              <button
                type="button"
                :disabled="busy"
                :aria-pressed="selected === item.name"
                class="block w-full truncate px-3 py-2 text-start text-sm font-medium text-heading after:absolute after:inset-0"
                @click="chooseTemplate(item.name)"
              >
                {{ item.label ?? item.name }}
              </button>
              <div class="relative flex flex-wrap gap-2 border-t border-border p-2.5">
                <BaseButton
                  v-if="group.title === 'custom' || catalog.bases[item.name]"
                  type="button"
                  size="sm"
                  variant="white"
                  :disabled="busy"
                  :aria-label="$t('invoice_designs.' + (group.title === 'custom' ? 'edit_named' : 'copy_named'), { title: item.label ?? item.name })"
                  @click="openEditor(item.name)"
                >
                  <template #left="slotProps">
                    <BaseIcon :name="group.title === 'custom' ? 'PencilIcon' : 'DocumentDuplicateIcon'" :class="slotProps.class" />
                  </template>
                  {{ $t('invoice_designs.' + (group.title === 'custom' ? 'edit' : 'copy')) }}
                </BaseButton>
                <BaseButton
                  v-if="group.title === 'custom'"
                  type="button"
                  size="sm"
                  variant="white"
                  class="text-danger hover:text-danger"
                  :disabled="busy"
                  :aria-label="$t('invoice_designs.delete_named', { title: item.label ?? item.name })"
                  @click="deleting = { name: item.name, title: item.label ?? item.name }"
                >
                  <template #left="slotProps">
                    <BaseIcon name="TrashIcon" :class="slotProps.class" />
                  </template>
                  {{ $t('invoice_designs.delete') }}
                </BaseButton>
              </div>
            </div>
          </div>
        </section>

        <div class="flex flex-wrap items-center gap-2">
          <BaseButton
            v-if="selected"
            type="button"
            variant="gray"
            :disabled="busy"
            @click="viewing = true"
          >
            {{ $t('invoice_designs.preview_saved') }}
          </BaseButton>
          <BaseButton
            v-if="selected"
            type="button"
            variant="gray"
            :disabled="busy || isDefault"
            @click="setDefault(selected)"
          >
            {{ $t(isDefault ? 'invoice_designs.is_default' : 'invoice_designs.set_default') }}
          </BaseButton>
          <BaseButton v-if="catalog.default" type="button" variant="gray" :disabled="busy" @click="setDefault(null)">
            {{ $t('invoice_designs.clear_default') }}
          </BaseButton>
        </div>

      </template>
    </div>
  </section>

  <BaseModal :show="editing || viewing" size="lg" @close="closePreview">
    <template #header>
      {{ $t(editing ? (source ? 'invoice_designs.edit' : 'invoice_designs.new') : 'invoice_designs.pdf_preview') }}
    </template>

    <div class="invoice-design-body p-5 md:p-6" :class="{ 'has-editor': editing }">
      <section class="min-w-0 space-y-2" :aria-busy="previewLoading">
        <div class="flex min-h-6 flex-wrap items-center justify-between gap-2">
          <h3 class="text-sm font-medium text-heading">{{ $t('invoice_designs.pdf_preview') }}</h3>
          <p v-if="previewLoading" role="status" class="text-sm text-muted">
            {{ $t('invoice_designs.updating_preview') }}
          </p>
        </div>
        <p v-if="previewFailed" role="alert" class="text-sm text-danger">
          {{ $t('invoice_designs.preview_failed') }}
        </p>
        <div class="invoice-design-preview space-y-3 overflow-auto rounded-lg border border-border bg-surface-muted p-3">
          <img
            v-for="(page, index) in previewPages"
            :key="page"
            :src="page"
            :alt="$t('invoice_designs.preview_page', { number: index + 1 })"
            class="mx-auto block h-auto w-full max-w-lg bg-white shadow-sm"
          >
        </div>
      </section>

      <form v-if="editing" id="invoice-design-editor" class="min-w-0 space-y-4" @submit.prevent="publish">
        <p v-if="error" role="alert" class="text-sm text-danger">
          {{ $t('invoice_designs.error') }}
        </p>
        <fieldset :disabled="busy" class="grid gap-4">
          <label class="space-y-1">
            <span class="block text-sm font-medium text-heading">{{ $t('invoice_designs.name') }}</span>
            <input
              v-model.trim="draft.title"
              required
              maxlength="80"
              class="w-full rounded-md border border-border bg-surface p-2 text-heading"
            >
          </label>
          <label v-for="field in colorFields" :key="field" class="space-y-1">
            <span class="block text-sm font-medium text-heading">{{ $t('invoice_designs.' + field) }}</span>
            <input v-model="draft[field]" type="color" class="h-10 w-full rounded-md border border-border bg-surface p-1">
          </label>
          <label class="space-y-1">
            <span class="block text-sm font-medium text-heading">{{ $t('invoice_designs.logo_height') }}</span>
            <input
              v-model.number="draft.logo_height"
              type="number"
              required
              min="24"
              max="100"
              class="w-full rounded-md border border-border bg-surface p-2 text-heading"
            >
          </label>
          <label class="space-y-1">
            <span class="block text-sm font-medium text-heading">{{ $t('invoice_designs.logo_alignment') }}</span>
            <select v-model="draft.logo_alignment" class="w-full rounded-md border border-border bg-surface p-2 text-heading">
              <option v-for="alignment in alignments" :key="alignment" :value="alignment">
                {{ $t('invoice_designs.' + alignment) }}
              </option>
            </select>
          </label>
        </fieldset>
      </form>
    </div>

    <template #footer>
      <div class="flex shrink-0 justify-end gap-2 border-t border-line-light px-5 py-3 md:px-6">
        <BaseButton type="button" variant="gray" :disabled="busy" @click="closePreview">
          {{ $t(editing ? 'invoice_designs.cancel' : 'invoice_designs.close') }}
        </BaseButton>
        <BaseButton v-if="editing" type="submit" form="invoice-design-editor" :disabled="busy">
          {{ $t('invoice_designs.save_changes') }}
        </BaseButton>
      </div>
    </template>
  </BaseModal>
  <BaseModal :show="Boolean(deleting)" @close="deleting = null">
    <template #header>{{ $t('invoice_designs.confirm_delete_title') }}</template>
    <p class="p-5 text-sm text-body">{{ $t('invoice_designs.confirm_delete', { title: deleting?.title }) }}</p>
    <template #footer>
      <div class="flex justify-end gap-2 p-4">
        <BaseButton type="button" variant="gray" @click="deleting = null">{{ $t('invoice_designs.cancel') }}</BaseButton>
        <BaseButton type="button" variant="danger" @click="removeTemplate">{{ $t('invoice_designs.delete') }}</BaseButton>
      </div>
    </template>
  </BaseModal>
</template>

<style scoped>
.invoice-design-page { margin: 1.5rem auto; max-width: 72rem; }
.invoice-design-grid { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr)); }
.invoice-design-body { display: grid; gap: 1.25rem; }
.invoice-design-preview { height: 42vh; min-height: 12rem; }
@media (min-width: 1024px) {
  .invoice-design-body.has-editor { grid-template-columns: minmax(0, 2fr) minmax(17rem, 1fr); }
  .invoice-design-preview { height: min(62vh, 46rem); }
}

.template-thumbnail {
  aspect-ratio: 5 / 6;
  container-type: inline-size;
}

.template-thumbnail iframe {
  display: block;
  width: 794px;
  height: 1000px;
  border: 0;
  pointer-events: none;
  transform: scale(tan(atan2(100cqw, 794px)));
  transform-origin: top left;
}
</style>

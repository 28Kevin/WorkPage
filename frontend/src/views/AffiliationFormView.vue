<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AlertMessage from '@/components/AlertMessage.vue'
import FormField from '@/components/FormField.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import api, { parseApiError } from '@/services/api'
import { openAffiliationPdf } from '@/services/pdf'
import { useCatalogStore } from '@/stores/catalogs'

const route = useRoute()
const router = useRouter()
const catalogs = useCatalogStore()

const affiliationId = computed(() => route.params.id || null)
const isEditing = computed(() => Boolean(affiliationId.value))

/** Fecha local en AAAA-MM-DD: toISOString daría la de UTC, que en la noche ya es mañana. */
function localDate(date) {
  const pad = (value) => String(value).padStart(2, '0')

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** Día siguiente a una fecha AAAA-MM-DD. */
function nextDay(value) {
  const date = new Date(`${value}T00:00:00`)
  date.setDate(date.getDate() + 1)

  return localDate(date)
}

const now = new Date()
const today = localDate(now)

// Lo que se repite de una constancia a otra se recuerda en este navegador.
const DEFAULTS_KEY = 'emo.affiliation-defaults'
const REMEMBERED = ['city', 'arl_name', 'company_name', 'work_center', 'risk_class', 'contribution_rate', 'contributor_type', 'status']

function readDefaults() {
  try {
    return JSON.parse(localStorage.getItem(DEFAULTS_KEY)) ?? {}
  } catch {
    return {}
  }
}

const form = reactive({
  city: 'Bogotá',
  issue_date: today,
  issue_time: now.toTimeString().slice(0, 8),
  arl_name: '',
  company_name: '',
  work_center: '',
  risk_class: 1,
  contribution_rate: 0.522,
  document_type: 'C',
  document_number: '',
  full_name: '',
  start_date: nextDay(today),
  end_date: '',
  contributor_type: 'Dependiente',
  status: 'Por iniciar',
  ...readDefaults(),
})

/**
 * La afiliación suele empezar el día siguiente a la expedición: mientras el
 * usuario no la cambie a mano, sigue a la fecha de expedición.
 */
const startTouched = ref(false)

watch(() => form.issue_date, (value) => {
  if (!startTouched.value && value) form.start_date = nextDay(value)
})

const DOCUMENT_TYPES = [
  { value: 'C', label: 'C · Cédula de ciudadanía' },
  { value: 'CE', label: 'CE · Cédula de extranjería' },
  { value: 'PA', label: 'PA · Pasaporte' },
  { value: 'TI', label: 'TI · Tarjeta de identidad' },
  { value: 'PPT', label: 'PPT · Permiso por protección temporal' },
]

const errors = ref({})
const message = ref(null)
const ready = ref(false)
const submitting = ref(false)
const previewing = ref(false)
const nextCode = ref(null)

onMounted(async () => {
  try {
    catalogs.load().catch(() => {})

    if (isEditing.value) {
      await loadAffiliation()
    } else {
      const { data } = await api.get('/affiliations/next-order-number')
      nextCode.value = data.next_order_code
    }
  } catch (err) {
    message.value = parseApiError(err).message
  } finally {
    ready.value = true
  }
})

async function loadAffiliation() {
  const { data } = await api.get(`/affiliations/${affiliationId.value}`)
  const affiliation = data.data

  // Al corregir, la fecha de inicio ya es la guardada: no se recalcula sola.
  startTouched.value = true

  Object.assign(form, {
    city: affiliation.city,
    issue_date: affiliation.issue_date,
    issue_time: affiliation.issue_time,
    arl_name: affiliation.arl_name,
    company_name: affiliation.company_name,
    work_center: affiliation.work_center,
    risk_class: affiliation.risk_class,
    contribution_rate: affiliation.contribution_rate,
    document_type: affiliation.worker_document_type,
    document_number: affiliation.document_number,
    full_name: affiliation.full_name,
    start_date: affiliation.start_date,
    end_date: affiliation.end_date || '',
    contributor_type: affiliation.contributor_type,
    status: affiliation.status,
  })

  nextCode.value = affiliation.order_code
}

function payload() {
  return {
    ...form,
    risk_class: Number(form.risk_class),
    contribution_rate: Number(form.contribution_rate),
    end_date: form.end_date || null,
  }
}

async function save() {
  const { data } = isEditing.value
    ? await api.put(`/affiliations/${affiliationId.value}`, payload())
    : await api.post('/affiliations', payload())

  try {
    localStorage.setItem(DEFAULTS_KEY, JSON.stringify(Object.fromEntries(REMEMBERED.map((key) => [key, form[key]]))))
  } catch {
    // Sin almacenamiento simplemente no se recuerdan.
  }

  return data.data
}

/** Guarda y abre la constancia en otra pestaña sin salir del formulario. */
async function preview() {
  previewing.value = true
  errors.value = {}
  message.value = null

  try {
    const affiliation = await save()

    if (!isEditing.value) {
      await router.replace({ name: 'admin.affiliations.edit', params: { id: affiliation.id } })
    }

    await openAffiliationPdf(affiliation.id)
  } catch (error) {
    reportError(error)
  } finally {
    previewing.value = false
  }
}

async function submit() {
  submitting.value = true
  errors.value = {}
  message.value = null

  try {
    const affiliation = await save()

    router.push({ name: 'admin.affiliations', query: { saved: affiliation.order_code } })
  } catch (error) {
    reportError(error)
  } finally {
    submitting.value = false
  }
}

function reportError(error) {
  const parsed = parseApiError(error)

  errors.value = parsed.errors
  message.value = parsed.message
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<template>
  <div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">
          {{ isEditing ? 'Corregir constancia' : 'Nueva constancia de afiliación' }}
        </h1>
        <p class="mt-1 text-sm text-slate-600">
          La constancia la expide el centro médico a su nombre, con los datos de afiliación verificados.
          No reemplaza el certificado de la ARL.
        </p>
      </div>

      <div v-if="nextCode" class="rounded-lg border border-brand-200 bg-brand-50 px-4 py-2 text-right">
        <p class="text-xs font-medium tracking-wide text-brand-700 uppercase">Consecutivo</p>
        <p class="font-mono text-sm font-bold text-brand-900">{{ nextCode }}</p>
      </div>
    </div>

    <AlertMessage v-if="message" variant="error" class="mb-4">{{ message }}</AlertMessage>

    <LoadingSpinner v-if="!ready" label="Cargando formulario…" />

    <form v-else class="space-y-5" @submit.prevent="submit">
      <!-- ===================================================== Expedición -->
      <section class="card">
        <header class="section-heading">
          <span class="section-badge">A</span>
          <h2 class="text-sm font-bold text-slate-900">Expedición</h2>
        </header>

        <div class="grid gap-4 p-5 sm:grid-cols-3">
          <FormField v-slot="{ id, hasError }" label="Ciudad" :error="errors.city" required>
            <input :id="id" v-model="form.city" type="text" class="field-input" :class="{ 'field-input-error': hasError }" required>
          </FormField>

          <FormField
            v-slot="{ id, hasError }"
            label="Fecha de expedición"
            :error="errors.issue_date"
            hint="Sale arriba y al pie de la constancia."
            required
          >
            <input :id="id" v-model="form.issue_date" type="date" class="field-input" :class="{ 'field-input-error': hasError }" required>
          </FormField>

          <FormField
            v-slot="{ id, hasError }"
            label="Hora de expedición"
            :error="errors.issue_time"
            hint="Sale al pie, junto a la fecha."
            required
          >
            <input :id="id" v-model="form.issue_time" type="time" step="1" class="field-input" :class="{ 'field-input-error': hasError }" required>
          </FormField>
        </div>
      </section>

      <!-- ================================================== Trabajador -->
      <section class="card">
        <header class="section-heading">
          <span class="section-badge">B</span>
          <h2 class="text-sm font-bold text-slate-900">Trabajador y afiliación</h2>
        </header>

        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
          <FormField v-slot="{ id, hasError }" label="Nombre" :error="errors.full_name" required>
            <input :id="id" v-model="form.full_name" type="text" class="field-input" :class="{ 'field-input-error': hasError }"
                   placeholder="Apellidos y nombres" required>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Tipo de documento" :error="errors.document_type">
            <select :id="id" v-model="form.document_type" class="field-input" :class="{ 'field-input-error': hasError }">
              <option v-for="type in DOCUMENT_TYPES" :key="type.value" :value="type.value">{{ type.label }}</option>
            </select>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Número de identificación" :error="errors.document_number" required>
            <input :id="id" v-model="form.document_number" type="text" inputmode="numeric" class="field-input"
                   :class="{ 'field-input-error': hasError }" placeholder="Sin puntos ni comas" required>
          </FormField>

          <FormField
            v-slot="{ id, hasError }"
            label="Fecha inicio afiliación"
            :error="errors.start_date"
            hint="Por defecto, el día siguiente a la expedición."
            required
          >
            <input :id="id" v-model="form.start_date" type="date" class="field-input" :class="{ 'field-input-error': hasError }"
                   required @input="startTouched = true">
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Fecha fin afiliación" :error="errors.end_date" hint="Vacía si sigue vigente.">
            <input :id="id" v-model="form.end_date" type="date" class="field-input" :class="{ 'field-input-error': hasError }">
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Tipo de cotizante" :error="errors.contributor_type" required>
            <input :id="id" v-model="form.contributor_type" type="text" list="contributor-types" class="field-input"
                   :class="{ 'field-input-error': hasError }" required>
            <datalist id="contributor-types">
              <option value="Dependiente" />
              <option value="Independiente" />
            </datalist>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Estado" :error="errors.status" required>
            <input :id="id" v-model="form.status" type="text" list="affiliation-statuses" class="field-input"
                   :class="{ 'field-input-error': hasError }" required>
            <datalist id="affiliation-statuses">
              <option value="Por iniciar" />
              <option value="Activo" />
              <option value="Retirado" />
            </datalist>
          </FormField>
        </div>
      </section>

      <!-- ============================================ Empresa y cotización -->
      <section class="card">
        <header class="section-heading">
          <span class="section-badge">C</span>
          <h2 class="text-sm font-bold text-slate-900">Empresa, ARL y cotización</h2>
        </header>

        <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
          <FormField v-slot="{ id, hasError }" label="ARL" :error="errors.arl_name" required>
            <input :id="id" v-model="form.arl_name" type="text" list="arl-names" class="field-input"
                   :class="{ 'field-input-error': hasError }" placeholder="Nombre de la administradora" required>
            <datalist id="arl-names">
              <option v-for="arl in catalogs.arls" :key="arl.id" :value="arl.name" />
            </datalist>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Empresa empleadora" :error="errors.company_name" required>
            <input :id="id" v-model="form.company_name" type="text" class="field-input" :class="{ 'field-input-error': hasError }" required>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Centro de trabajo" :error="errors.work_center" required>
            <input :id="id" v-model="form.work_center" type="text" class="field-input" :class="{ 'field-input-error': hasError }"
                   placeholder="0000000001 CONSTRUCCION" required>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Clase de riesgo" :error="errors.risk_class" required>
            <select :id="id" v-model="form.risk_class" class="field-input" :class="{ 'field-input-error': hasError }" required>
              <option v-for="level in 5" :key="level" :value="level">Clase {{ level }}</option>
            </select>
          </FormField>

          <FormField v-slot="{ id, hasError }" label="Porcentaje de cotización" :error="errors.contribution_rate" required>
            <input :id="id" v-model="form.contribution_rate" type="number" min="0" max="100" step="0.001" class="field-input"
                   :class="{ 'field-input-error': hasError }" required>
          </FormField>
        </div>
      </section>

      <div class="flex flex-wrap items-center justify-end gap-3">
        <RouterLink :to="{ name: 'admin.affiliations' }" class="btn-secondary">Cancelar</RouterLink>

        <button type="button" class="btn-secondary" :disabled="previewing || submitting" @click="preview">
          {{ previewing ? 'Generando…' : 'Guardar y previsualizar' }}
        </button>

        <button type="submit" class="btn-primary" :disabled="submitting || previewing">
          <template v-if="submitting">Guardando…</template>
          <template v-else>{{ isEditing ? 'Guardar correcciones' : 'Generar constancia' }}</template>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
// Business data form in tabs; one toast per attempt and the focus goes to the first field with an error.
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useBusinessStore } from '@/stores/business'
import { useCountryStore } from '@/stores/country'
import { useToast } from '@/composables/useToast'
import {
  BUSINESS_TABS,
  SCHEDULE_TAB,
  VISIBILITY_FIELD,
  businessErrorSummary,
  isTab,
  toBusinessForm,
  validateBusiness,
} from '@/lib/businessForm'
import BusinessFields from '@/components/admin/business/BusinessFields.vue'
import SpecialDateList from '@/components/admin/business/SpecialDateList.vue'
import WeekHoursBoard from '@/components/admin/business/WeekHoursBoard.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppTabs from '@/components/ui/navigation/AppTabs.vue'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'

const props = defineProps({ business: { type: Object, required: true } })

const store = useBusinessStore()
const countryStore = useCountryStore()
const { error: countriesError } = storeToRefs(countryStore)
const toast = useToast()
const route = useRoute()
const router = useRouter()
const formEl = useTemplateRef('formEl')

const form = ref(toBusinessForm(props.business))
const errors = ref({})
const submitting = ref(false)

countryStore.load()

watch(countriesError, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => countryStore.load() } })
})

// The open tab lives in the URL (?tab=contact).
const activeTab = computed({
  get: () => (isTab(route.query.tab) ? route.query.tab : BUSINESS_TABS[0].key),
  set: (tab) => router.replace({ query: { ...route.query, tab } }),
})

// «Horario» saves on its own: the data tabs keep their form, their button and the visibility switch.
const DATA_TABS = BUSINESS_TABS.filter((tab) => tab.key !== SCHEDULE_TAB)
const onSchedule = computed(() => activeTab.value === SCHEDULE_TAB)

const clearError = (key) => delete errors.value[key]

async function reportErrors(found) {
  const summary = businessErrorSummary(found, activeTab.value)
  errors.value = found
  toast.error(summary.message)
  if (summary.tab !== activeTab.value) await router.replace({ query: { ...route.query, tab: summary.tab } })
  await nextTick()
  formEl.value?.querySelector(`#business-panel-${summary.tab} [aria-invalid="true"]`)?.focus()
}

async function submit() {
  if (submitting.value) return

  const found = validateBusiness(form.value)
  if (Object.keys(found).length) return reportErrors(found)

  submitting.value = true
  try {
    const message = await store.save({ ...form.value })
    errors.value = {}
    toast.success(message)
  } catch (cause) {
    if (cause.fields) await reportErrors(cause.fields)
    else toast.error(cause.message)
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="space-y-6">
    <Teleport defer to="#business-visibility">
      <div v-show="!onSchedule" class="w-full rounded-md border border-border bg-surface px-4 py-1 sm:w-auto">
        <ToggleSwitch v-model="form[VISIBILITY_FIELD]" label="Visible en la web" />
        <p class="pb-2 text-sm text-ink-soft">
          {{ form[VISIBILITY_FIELD] ? 'El público ve estos datos.' : 'Oculto hasta que lo vuelvas a activar.' }}
        </p>
      </div>
    </Teleport>

    <div class="rounded-md border border-border bg-surface">
      <AppTabs v-model="activeTab" :tabs="BUSINESS_TABS" id-prefix="business" label="Datos del negocio" class="px-3 lg:px-4" />
      <form id="business-form" ref="formEl" :aria-busy="submitting" novalidate @submit.prevent="submit">
        <div
          v-for="tab in DATA_TABS"
          v-show="tab.key === activeTab"
          :id="`business-panel-${tab.key}`"
          :key="tab.key"
          role="tabpanel"
          :aria-labelledby="`business-tab-${tab.key}`"
          class="space-y-5 p-5 lg:p-6"
        >
          <p v-if="tab.hint" class="text-sm text-ink-soft">{{ tab.hint }}</p>
          <BusinessFields v-model="form" :fields="tab.fields" :errors="errors" @edit="clearError" />
        </div>
      </form>
      <div
        v-show="onSchedule"
        :id="`business-panel-${SCHEDULE_TAB}`"
        role="tabpanel"
        :aria-labelledby="`business-tab-${SCHEDULE_TAB}`"
        class="grid gap-10 p-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:items-start lg:gap-12 lg:p-6"
      >
        <WeekHoursBoard :hours="business.hours ?? []" :version="business.hours_updated_at" />
        <SpecialDateList :dates="business.special_dates ?? []" />
      </div>
    </div>

    <AppButton v-show="!onSchedule" type="submit" form="business-form" :disabled="submitting" class="w-full disabled:opacity-60 lg:w-auto">
      {{ submitting ? 'Guardando…' : 'Guardar cambios' }}
    </AppButton>
  </div>
</template>

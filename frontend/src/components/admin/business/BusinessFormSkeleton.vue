<script setup>
// Same shape as BusinessForm (tabs, first tab fields and the save button) while the data loads.
</script>

<template>
  <div role="status" class="space-y-6">
    <span class="sr-only">Cargando los datos del negocio…</span>

    <div aria-hidden="true" class="rounded-md border border-border bg-surface">
      <div class="flex gap-4 overflow-hidden border-b border-border px-6 py-3">
        <div v-for="n in 4" :key="n" class="h-6 w-20 shrink-0 rounded-pill bg-primary-soft motion-safe:animate-pulse lg:w-32" />
      </div>
      <div class="space-y-5 p-5 lg:p-6">
        <div class="h-5 w-3/4 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <div class="grid gap-x-6 gap-y-5 lg:grid-cols-2">
          <div v-for="n in 4" :key="n" class="space-y-2">
            <div class="h-4 w-24 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-12 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="space-y-2 lg:col-span-2">
            <div class="h-4 w-24 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-28 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          </div>
        </div>
      </div>
    </div>

    <div aria-hidden="true" class="h-12 w-full rounded-pill bg-primary-soft motion-safe:animate-pulse lg:w-44" />
  </div>
</template>

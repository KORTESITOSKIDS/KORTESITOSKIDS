<script setup>
import WorkerSelectionSkeleton from '@/components/admin/services/WorkerSelectionSkeleton.vue'
</script>

<template>
  <div role="status" class="space-y-4">
    <span class="sr-only">Cargando servicio…</span>

    <div aria-hidden="true" class="grid items-start gap-4 lg:grid-cols-[3fr_2fr]">
      <div class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:p-5">
        <div class="h-8 w-44 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="space-y-1.5">
          <div class="h-5 w-32 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="space-y-1.5">
          <div class="h-5 w-24 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-25 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-5 w-52 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <div v-for="field in 2" :key="field" class="space-y-1.5">
            <div class="h-5 w-24 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          </div>
        </div>
        <div v-for="toggle in 2" :key="toggle" class="flex min-h-16 items-center justify-between gap-4 rounded-sm border border-border bg-bg px-3 py-2">
          <div class="min-w-0 flex-1 space-y-2">
            <div class="h-5 w-36 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-4 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="h-7 w-12 shrink-0 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>

      <div class="min-w-0 rounded-md border border-border bg-surface p-4 lg:p-5">
        <div class="mb-1.5 flex items-center justify-between gap-2">
          <div class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-4 w-16 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="space-y-2">
          <div class="mx-auto aspect-[4/3] w-full max-w-56 rounded-sm bg-primary-soft motion-safe:animate-pulse lg:max-w-none" />
          <div class="h-5 w-52 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="flex flex-wrap items-center justify-between gap-1">
            <div class="h-12 w-44 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-12 w-20 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
        </div>
        <div class="mt-4 space-y-2">
          <div class="flex items-center justify-between gap-2">
            <div class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-4 w-16 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="aspect-video rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-5 w-48 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-12 w-44 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
    </div>

    <div aria-hidden="true" class="min-w-0 rounded-md border border-border bg-surface p-4 lg:p-5">
      <div class="mb-3 h-8 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      <WorkerSelectionSkeleton />
    </div>
    <div aria-hidden="true" class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
      <div class="h-13 rounded-pill bg-primary-soft motion-safe:animate-pulse sm:w-32" />
      <div class="h-13 rounded-pill bg-primary-soft motion-safe:animate-pulse sm:w-44" />
    </div>
  </div>
</template>

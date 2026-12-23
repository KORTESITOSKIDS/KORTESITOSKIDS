<script setup>
import WorkerSelectionSkeleton from '@/components/admin/services/WorkerSelectionSkeleton.vue'
</script>

<template>
  <div role="status" class="space-y-4 max-lg:pb-20 lg:space-y-5">
    <span class="sr-only">Cargando servicio…</span>

    <div aria-hidden="true" class="flex flex-wrap items-end justify-between gap-4 lg:gap-5">
      <div class="min-w-0 flex-[1_1_30rem] space-y-1.5">
        <div class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-8 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse lg:h-11" />
        <div class="flex flex-wrap items-center gap-x-3.5 gap-y-2">
          <div class="h-6 w-16 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-6 w-40 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-5 w-72 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="flex shrink-0 gap-3 max-lg:hidden">
        <div class="h-13 w-32 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-13 w-52 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>

    <div aria-hidden="true" class="grid items-start gap-4 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)] lg:gap-5">
      <div class="min-w-0 space-y-4 lg:space-y-5">
        <div class="space-y-4 rounded-md border border-border bg-surface p-4 lg:space-y-5 lg:p-6">
          <div class="h-7 w-44 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="space-y-1.5">
            <div class="h-5 w-40 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="space-y-1.5">
            <div class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-26 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-5 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)]">
            <div class="space-y-1.5">
              <div class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
            </div>
            <div class="space-y-1.5">
              <div class="h-5 w-20 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              <div class="h-27.5 rounded-lg bg-primary-soft motion-safe:animate-pulse sm:h-14.5 sm:rounded-pill" />
            </div>
          </div>
        </div>

        <div class="space-y-4 rounded-md border border-border bg-surface p-4 lg:p-6">
          <div class="h-7 w-36 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="grid gap-6 sm:grid-cols-2 sm:gap-4">
            <div v-for="media in 2" :key="media" class="space-y-2">
              <div class="flex justify-between gap-2">
                <div class="h-5 w-32 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
                <div class="h-5 w-16 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              </div>
              <div class="aspect-video rounded-sm bg-primary-soft motion-safe:animate-pulse sm:aspect-[4/3]" />
              <div class="h-5 w-48 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              <div class="h-12 w-44 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            </div>
          </div>
        </div>
      </div>

      <div class="min-w-0 space-y-4 lg:space-y-5">
        <div class="space-y-4 rounded-md border border-border bg-surface p-4 lg:p-6">
          <div class="h-7 w-32 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div v-for="toggle in 2" :key="toggle" class="flex min-h-16 items-center justify-between gap-4 rounded-sm border border-border px-3 py-2">
            <div class="min-w-0 flex-1 space-y-2">
              <div class="h-5 w-40 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              <div class="h-4 w-56 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            </div>
            <div class="h-7 w-12 shrink-0 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <div class="space-y-2 border-t-2 border-dashed border-border pt-4">
            <div class="h-5 w-20 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="flex min-h-12 items-center justify-between gap-3">
              <div class="h-9 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
              <div class="h-5 w-44 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            </div>
            <div class="h-4 w-64 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
        </div>

        <div class="rounded-md border border-border bg-surface p-4 lg:p-6">
          <div class="mb-4 flex items-center justify-between gap-3">
            <div class="h-7 w-40 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
            <div class="h-6 w-14 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          </div>
          <WorkerSelectionSkeleton />
        </div>
      </div>
    </div>
  </div>
</template>

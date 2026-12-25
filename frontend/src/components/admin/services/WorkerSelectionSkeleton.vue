<template>
  <div role="status" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
    <span class="sr-only">Cargando trabajadores…</span>
    <div
      v-for="row in 2"
      :key="row"
      aria-hidden="true"
      class="flex min-h-16 items-center gap-3 rounded-sm border border-border bg-surface p-3"
    >
      <div class="size-5 shrink-0 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
      <div class="size-10 shrink-0 rounded-full bg-primary-soft motion-safe:animate-pulse" />
      <div class="min-w-0 flex-1 space-y-1">
        <div class="h-4 w-32 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-4 w-20 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>
  </div>
</template>

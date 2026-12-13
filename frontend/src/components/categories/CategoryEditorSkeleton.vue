<template>
  <div class="rounded-lg border border-border bg-surface p-4 sm:p-6" role="status">
    <span class="sr-only">Cargando categoría…</span>
    <div aria-hidden="true" class="grid gap-6 lg:grid-cols-2">
      <div class="space-y-5">
        <div class="space-y-2">
          <div class="h-5 w-20 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="flex min-h-12 items-center justify-between gap-4">
          <div class="h-5 w-44 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-6 w-11 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
        <div class="space-y-3 border-t border-border pt-4">
          <div class="h-5 w-36 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
          <div class="h-4 w-52 max-w-full rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        </div>
      </div>
      <div class="space-y-3">
        <div class="h-5 w-44 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="aspect-[4/3] rounded-sm bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-12 w-36 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>
  </div>
</template>

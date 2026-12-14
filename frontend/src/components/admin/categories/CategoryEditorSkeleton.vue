<template>
  <div class="pt-2" role="status">
    <span class="sr-only">Cargando categoría…</span>
    <div aria-hidden="true" class="grid gap-4 lg:grid-cols-2 lg:grid-rows-[auto_1fr] lg:gap-x-5">
      <div class="space-y-2 lg:col-start-1 lg:row-start-1">
        <div class="h-5 w-20 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-13 rounded-sm bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <div class="space-y-2 lg:col-start-2 lg:row-span-2 lg:row-start-1">
        <div class="h-5 w-24 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="mx-auto aspect-[4/3] w-full max-w-56 rounded-sm bg-primary-soft motion-safe:animate-pulse lg:max-w-none" />
        <div class="h-4 w-40 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
      <div class="flex min-h-13 items-center justify-between gap-4 rounded-sm bg-bg px-3 lg:col-start-1 lg:row-start-2 lg:self-start">
        <div class="h-5 w-36 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <div class="h-7 w-12 shrink-0 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
      </div>
    </div>
  </div>
</template>

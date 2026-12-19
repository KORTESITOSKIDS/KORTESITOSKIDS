<template>
  <!-- Same size as CategoryHero: change both together so the page doesn't jump -->
  <div role="status">
    <span class="sr-only">Cargando categoría…</span>
    <div class="flex h-44 gap-3 rounded-lg bg-primary-soft p-3 motion-safe:animate-pulse lg:h-56 lg:gap-5 lg:p-5" aria-hidden="true">
      <div class="flex-1 rounded-md bg-surface lg:max-w-105" />
      <div class="ml-auto w-2/5 max-[374px]:w-1/3 lg:h-full rounded-md bg-surface lg:aspect-[4/3] lg:w-auto" />
    </div>
  </div>
</template>

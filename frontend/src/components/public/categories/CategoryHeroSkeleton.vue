<template>
  <!-- Same size as CategoryHero: change both together so the page doesn't jump -->
  <div role="status">
    <span class="sr-only">Cargando categoría…</span>
    <div class="relative" aria-hidden="true">
      <div class="aspect-[4/3] rounded-lg bg-primary-soft motion-safe:animate-pulse lg:aspect-auto lg:h-105" />
      <div class="relative mx-3 -mt-16 h-58 rounded-md bg-surface lg:absolute lg:bottom-8 lg:left-8 lg:mx-0 lg:mt-0 lg:h-51 lg:w-105" />
    </div>
  </div>
</template>

<!-- Awning stripe from the storefront. Decoration only. Starts with yellow so it
     does not blend into the magenta header. -->
<template>
  <div class="flex h-2.5 w-full overflow-hidden" aria-hidden="true">
    <template v-for="n in 4" :key="n">
      <div class="h-full flex-1 bg-yellow" />
      <div class="h-full flex-1 bg-surface" />
      <div class="h-full flex-1 bg-lime" />
      <div class="h-full flex-1 bg-surface" />
      <div class="h-full flex-1 bg-sky" />
      <div class="h-full flex-1 bg-surface" />
      <div class="h-full flex-1 bg-orange" />
      <div class="h-full flex-1 bg-surface" />
      <div class="h-full flex-1 bg-primary" />
      <div class="h-full flex-1 bg-surface" />
    </template>
  </div>
</template>

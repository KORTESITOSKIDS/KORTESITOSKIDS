<script setup>
import { PhArrowLeft } from '@phosphor-icons/vue'
import BrandMark from '@/components/layout/brand/BrandMark.vue'
import StripeDivider from '@/components/layout/brand/StripeDivider.vue'
</script>

<template>
  <div class="min-h-dvh bg-bg lg:grid lg:grid-cols-2">
    <aside class="sticky top-0 hidden h-dvh flex-col overflow-hidden bg-primary text-white lg:flex">
      <div class="flex flex-1 flex-col justify-between gap-8 p-12">
        <RouterLink :to="{ name: 'home' }" class="inline-flex w-fit" aria-label="Kortesitos Kids, ir al inicio">
          <BrandMark size="md" on-dark />
        </RouterLink>

        <div class="space-y-4">
          <p class="max-w-sm text-3xl font-bold">Cortes felices para los peques.</p>
          <p class="max-w-sm text-lg">Con tu cuenta reservas más rápido y llevamos el registro de cada visita.</p>
        </div>

        <img src="@/assets/image/about/LogoK.png" alt="" class="mx-auto w-full max-w-xs rounded-lg" />
      </div>
      <StripeDivider />
    </aside>

    <div class="flex min-h-dvh flex-col">
      <header class="lg:hidden">
        <div class="flex h-16 items-center px-4 md:px-6">
          <RouterLink :to="{ name: 'home' }" aria-label="Kortesitos Kids, ir al inicio">
            <BrandMark />
          </RouterLink>
        </div>
        <StripeDivider />
      </header>

      <div class="px-4 pt-4 md:px-6 lg:px-12 lg:pt-10">
        <RouterLink
          :to="{ name: 'home' }"
          class="inline-flex min-h-12 items-center gap-2 text-sm font-medium text-ink-soft hover:text-primary-hover"
        >
          <PhArrowLeft :size="18" weight="bold" aria-hidden="true" />
          Volver al inicio
        </RouterLink>
      </div>

      <main class="flex flex-1 items-start justify-center px-4 pt-4 pb-12 md:px-6 lg:px-12 lg:pt-12">
        <div class="w-full max-w-md">
          <RouterView />
        </div>
      </main>
    </div>
  </div>
</template>

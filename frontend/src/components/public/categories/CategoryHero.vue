<script setup>
// Category page hero: full photo with a frosted card holding the name and the booking button.
import { PhArrowRight } from '@phosphor-icons/vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { categoryImage } from '@/lib/images'

defineProps({
  category: { type: Object, required: true },
})
</script>

<template>
  <section aria-labelledby="category-title" class="relative lg:h-105 lg:overflow-hidden lg:rounded-lg lg:bg-primary-soft">
    <img
      :src="categoryImage(category)"
      alt=""
      class="aspect-[4/3] w-full rounded-lg bg-primary-soft object-cover lg:absolute lg:inset-0 lg:aspect-auto lg:h-full lg:rounded-none lg:object-[center_75%]"
    />
    <div class="absolute inset-0 hidden bg-linear-to-t from-ink/30 to-transparent to-50% lg:block" aria-hidden="true" />

    <div
      class="glass-label relative mx-3 -mt-16 flex flex-col items-start gap-3 rounded-md p-5 lg:absolute lg:bottom-8 lg:left-8 lg:mx-0 lg:mt-0 lg:w-105 lg:p-7"
    >
      <span class="rounded-pill bg-primary-soft px-3 py-1 text-sm font-semibold tracking-widest text-primary-hover uppercase">
        Categoría
      </span>
      <h1 id="category-title" class="text-2xl lg:text-3xl">{{ category.name }}</h1>
      <div class="flex w-full flex-col items-center gap-1 lg:flex-row lg:gap-5">
        <AppButton to="/book" block class="lg:w-auto">Reservar cita</AppButton>
        <RouterLink
          :to="{ path: '/services', query: { category: category.slug } }"
          class="inline-flex min-h-12 items-center gap-1 font-medium text-ink transition-colors hover:text-primary-hover"
        >
          Ver sus servicios <PhArrowRight :size="20" class="text-primary-hover" aria-hidden="true" />
        </RouterLink>
      </div>
    </div>
  </section>
</template>

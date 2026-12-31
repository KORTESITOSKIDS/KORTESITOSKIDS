<script setup>
// Gray version of the service ticket and its stub, the same size, while the data loads.
const block = 'rounded-pill bg-sand motion-safe:animate-pulse'
</script>

<template>
  <div role="status">
    <span class="sr-only">Cargando el servicio…</span>
    <div aria-hidden="true">
      <div class="hidden h-12 w-32 rounded-pill bg-sand lg:block" />
      <div class="ticket -mx-4 -mt-8 lg:mx-0 lg:mt-6">
        <div class="ticket-detail lg:grid lg:grid-cols-[22rem_minmax(0,1fr)_18.75rem] lg:overflow-hidden lg:rounded-lg lg:bg-surface">
          <div class="h-[clamp(14rem,calc(100dvh-24rem),30rem)] bg-sand motion-safe:animate-pulse lg:h-full lg:min-h-100" />
          <div class="relative -mt-6 rounded-t-lg bg-bg px-4 pt-7 pb-6 lg:mt-0 lg:self-center lg:rounded-none lg:bg-transparent lg:px-10 lg:py-8">
            <div :class="block" class="h-8.75 w-3/4" />
            <div class="mt-2 flex h-12.5 flex-col justify-around lg:mt-3.5">
              <div :class="block" class="h-4.5 w-full" />
              <div :class="block" class="h-4.5 w-2/3" />
            </div>
            <div class="mt-4 flex h-8.75 justify-between lg:mt-7">
              <div :class="block" class="h-8 w-28 lg:hidden" />
              <div :class="block" class="h-8 w-20" />
            </div>
          </div>
          <div class="my-6 hidden flex-col items-center justify-center gap-4.5 border-l-2 border-dashed border-border px-8 lg:flex">
            <div :class="block" class="h-10 w-36" />
            <div :class="block" class="h-13 w-full" />
            <div :class="block" class="h-5 w-40" />
          </div>
        </div>
      </div>
      <div class="ticket fixed inset-x-4 bottom-[calc(0.75rem+env(safe-area-inset-bottom))] z-30 mx-auto max-w-136 lg:hidden">
        <div class="ticket-stub rounded-b-lg bg-surface px-3.5 pt-4 pb-3">
          <div :class="block" class="h-15" />
          <div :class="block" class="mx-auto mt-2 h-5 w-56" />
        </div>
      </div>
    </div>
  </div>
</template>

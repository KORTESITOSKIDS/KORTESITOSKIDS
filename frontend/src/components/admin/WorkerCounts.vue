<script setup>
// Completed services per worker: today, this week, this month.
defineProps({ workers: { type: Array, required: true } })
</script>

<template>
  <section class="space-y-3">
    <h2 class="text-xl">Servicios por trabajador</h2>
    <div class="overflow-hidden rounded-md border border-border bg-surface">
      <table class="w-full text-left">
        <thead class="bg-bg text-sm text-ink-soft">
          <tr>
            <th scope="col" class="px-4 py-3 font-medium">Trabajador</th>
            <th scope="col" class="px-3 py-3 text-center font-medium">Hoy</th>
            <th scope="col" class="px-3 py-3 text-center font-medium">Semana</th>
            <th scope="col" class="px-3 py-3 text-center font-medium">Mes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="w in workers" :key="w.id" class="border-t border-border">
            <th scope="row" class="px-4 py-3 font-semibold">
              {{ w.name }} <span class="block text-sm font-normal text-ink-soft">{{ w.role }}</span>
            </th>
            <td class="px-3 py-3 text-center text-lg font-bold">{{ w.day }}</td>
            <td class="px-3 py-3 text-center text-lg">{{ w.week }}</td>
            <td class="px-3 py-3 text-center text-lg">{{ w.month }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

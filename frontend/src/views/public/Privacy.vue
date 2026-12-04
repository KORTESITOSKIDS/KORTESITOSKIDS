<script setup>
const owner = {
  name: '[RAZÓN SOCIAL]',
  taxId: '[NIT]',
  address: '[DIRECCIÓN]',
  email: '[CORREO DE CONTACTO]',
  phone: '[TELÉFONO]',
  effectiveDate: '[FECHA DE VIGENCIA]',
}

const purposes = [
  'Crear y administrar tu cuenta en la app.',
  'Agendar tus citas y enviarte la confirmación por WhatsApp y correo.',
  'Llevar el registro de los servicios que tomas en el local.',
  'Atender tus consultas, quejas y solicitudes.',
]

const rights = [
  'Conocer, actualizar y rectificar tus datos.',
  'Pedir prueba de la autorización que nos diste.',
  'Saber qué uso le damos a tus datos.',
  'Presentar quejas ante la Superintendencia de Industria y Comercio.',
  'Revocar la autorización y pedir que borremos tus datos, cuando no exista un deber legal de conservarlos.',
  'Consultar tus datos de forma gratuita.',
]
</script>

<template>
  <article class="mx-auto max-w-3xl space-y-8 px-4 py-8 text-ink md:px-6 lg:py-12">
    <header class="space-y-2">
      <h1 class="text-2xl lg:text-3xl">Política de tratamiento de datos personales</h1>
      <p class="text-ink-soft">
        Kortesitos Kids cumple la Ley 1581 de 2012 y el Decreto 1074 de 2015. Aquí te contamos qué datos
        recogemos, para qué los usamos y cómo puedes ejercer tus derechos.
      </p>
    </header>

    <section class="space-y-3" aria-labelledby="privacy-owner">
      <h2 id="privacy-owner" class="text-xl">1. Responsable del tratamiento</h2>
      <ul class="space-y-1">
        <li><strong>Razón social:</strong> {{ owner.name }}</li>
        <li><strong>NIT:</strong> {{ owner.taxId }}</li>
        <li><strong>Dirección:</strong> {{ owner.address }}</li>
        <li><strong>Correo:</strong> {{ owner.email }}</li>
        <li><strong>Teléfono:</strong> {{ owner.phone }}</li>
      </ul>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-data">
      <h2 id="privacy-data" class="text-xl">2. Datos que recogemos</h2>
      <p>
        Tu nombre, correo electrónico y número de WhatsApp. De forma opcional, tu foto de perfil y tu género.
        También guardamos las citas que reservas y los servicios que tomas en el local.
      </p>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-purposes">
      <h2 id="privacy-purposes" class="text-xl">3. Para qué los usamos</h2>
      <ul class="list-disc space-y-1 ps-6">
        <li v-for="purpose in purposes" :key="purpose">{{ purpose }}</li>
      </ul>
      <p>No vendemos ni compartimos tus datos con terceros para publicidad.</p>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-rights">
      <h2 id="privacy-rights" class="text-xl">4. Tus derechos</h2>
      <ul class="list-disc space-y-1 ps-6">
        <li v-for="right in rights" :key="right">{{ right }}</li>
      </ul>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-requests">
      <h2 id="privacy-requests" class="text-xl">5. Cómo ejercer tus derechos</h2>
      <p>
        Escríbenos a <strong>{{ owner.email }}</strong> con tu nombre, tu correo o WhatsApp registrado y lo que
        solicitas. Respondemos las consultas en un máximo de 10 días hábiles y los reclamos en un máximo de
        15 días hábiles.
      </p>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-children">
      <h2 id="privacy-children" class="text-xl">6. Datos de niñas y niños</h2>
      <p>
        La cuenta es de una persona adulta. Si en el futuro registramos datos de niñas y niños, lo haremos con la
        autorización de su madre, padre o representante y respetando siempre su interés superior.
      </p>
    </section>

    <section class="space-y-3" aria-labelledby="privacy-security">
      <h2 id="privacy-security" class="text-xl">7. Seguridad</h2>
      <p>
        Guardamos tus datos en servidores protegidos, con contraseñas cifradas y conexiones seguras. Solo el
        personal autorizado del local puede consultarlos.
      </p>
    </section>

    <footer class="border-t border-border pt-4 text-sm text-ink-soft">
      Vigente desde {{ owner.effectiveDate }}.
    </footer>
  </article>
</template>

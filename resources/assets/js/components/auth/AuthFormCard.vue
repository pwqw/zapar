<template>
  <form
    :class="{ error: failed }"
    class="w-full max-w-[288px] space-y-3 rounded-xl border border-k-fg-3 bg-linear-to-b from-k-fg-3 to-k-fg-5 p-6 duration-500 sm:border sm:p-7"
    @submit.prevent="$emit('submit')"
  >
    <slot name="methods" />
    <slot />
  </form>
</template>

<script lang="ts" setup>
withDefaults(defineProps<{ failed?: boolean }>(), { failed: false })
defineEmits<{ (e: 'submit'): void }>()
</script>

<style lang="postcss" scoped>
@reference '@css/app.pcss';

@keyframes shake {
  8%,
  41% {
    transform: translateX(-10px);
  }
  25%,
  58% {
    transform: translateX(10px);
  }
  75% {
    transform: translateX(-5px);
  }
  92% {
    transform: translateX(5px);
  }
  0%,
  100% {
    transform: translateX(0);
  }
}

form.error {
  @apply border-red-500;
  animation: shake 0.5s;
}
</style>

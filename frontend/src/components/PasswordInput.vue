<script setup lang="ts">
import { computed, ref, useAttrs } from 'vue'
import { Eye, EyeOff } from 'lucide-vue-next'

defineOptions({ inheritAttrs: false })

const model = defineModel<string>({ default: '' })
const visible = ref(false)
const attrs = useAttrs()

const marginRegex = /^(?:m|mt|mb|my|ms|me)-/

const splitClasses = computed(() => {
  const raw = String(attrs.class ?? '')
  const tokens = raw.split(/\s+/).filter(Boolean)
  const wrapper: string[] = []
  const input: string[] = []

  for (const token of tokens) {
    if (marginRegex.test(token)) {
      wrapper.push(token)
    } else {
      input.push(token)
    }
  }

  return {
    wrapper: wrapper.join(' '),
    input: input.join(' '),
  }
})

const inputAttrs = computed(() => {
  const { class: _class, ...rest } = attrs
  return rest
})
</script>

<template>
  <div class="relative" :class="splitClasses.wrapper">
    <input
      v-bind="inputAttrs"
      v-model="model"
      :type="visible ? 'text' : 'password'"
      :class="[splitClasses.input, 'pr-10']"
    />
    <button
      type="button"
      :aria-label="visible ? 'Sembunyikan password' : 'Lihat password'"
      :title="visible ? 'Sembunyikan password' : 'Lihat password'"
      class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 transition hover:text-slate-600 focus:outline-none focus-visible:text-[#2563EB] dark:text-slate-500 dark:hover:text-slate-300"
      @click="visible = !visible"
    >
      <EyeOff v-if="visible" class="h-4 w-4" aria-hidden="true" />
      <Eye v-else class="h-4 w-4" aria-hidden="true" />
    </button>
  </div>
</template>

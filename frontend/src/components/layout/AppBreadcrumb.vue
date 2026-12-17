<script setup>
import { computed } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { ChevronRight } from 'lucide-vue-next'

const route = useRoute()

const crumbs = computed(() => {
  const metaCrumbs = route.meta?.breadcrumbs
  if (Array.isArray(metaCrumbs) && metaCrumbs.length) {
    return metaCrumbs
  }
  return [{ label: route.meta?.title || 'Halaman' }]
})
</script>

<template>
  <nav class="breadcrumb" aria-label="Breadcrumb">
    <template v-for="(item, idx) in crumbs" :key="idx">
      <ChevronRight v-if="idx > 0" :size="14" class="crumb-sep" />
      <RouterLink v-if="item.to && idx < crumbs.length - 1" :to="item.to" class="crumb-link">
        {{ item.label }}
      </RouterLink>
      <span v-else class="crumb-current">{{ item.label }}</span>
    </template>
  </nav>
</template>

<style scoped>
.breadcrumb {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12.5px;
  color: var(--color-text-muted);
  margin-bottom: 10px;
  flex-wrap: wrap;
}

.crumb-link:hover {
  color: var(--color-primary);
  text-decoration: underline;
}

.crumb-current {
  color: var(--color-text);
  font-weight: 500;
}

.crumb-sep {
  opacity: 0.6;
}
</style>

<script setup>
import { RouterView } from 'vue-router'
import ToastContainer from '@/components/common/ToastContainer.vue'
import GlobalLoader from '@/components/common/GlobalLoader.vue'
</script>

<template>
  <GlobalLoader />
  <RouterView />
  <ToastContainer />
</template>

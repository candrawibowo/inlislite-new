<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import SettingsView from '@/features/settings/SettingsView.vue'
import MasterDataView from '@/features/masters/MasterDataView.vue'
import AdminRbacView from '@/features/admin/AdminRbacView.vue'
import OperationsHubView from '@/features/operations/OperationsHubView.vue'

const route = useRoute()
const activeTab = computed<'settings' | 'masters' | 'rbac' | 'ops'>(() => {
  const t = route.query.tab
  if (t === 'masters' || t === 'rbac' || t === 'ops') return t
  return 'settings'
})
</script>

<template>
  <div>
    <SettingsView v-if="activeTab === 'settings'" />
    <MasterDataView v-else-if="activeTab === 'masters'" />
    <AdminRbacView v-else-if="activeTab === 'rbac'" />
    <OperationsHubView v-else />
  </div>
</template>

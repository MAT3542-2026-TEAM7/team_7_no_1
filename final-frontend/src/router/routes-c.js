// C — Loại thiết bị & mượn / trả.
import DeviceTypesListView from '@/views/admin/DeviceTypesListView.vue'
import DeviceTypeCreateView from '@/views/admin/DeviceTypeCreateView.vue'

export default [
  { path: '/admin/device-types', name: 'admin-device-types', component: DeviceTypesListView, meta: { requiresAdmin: true } },
  { path: '/admin/device-types/new', name: 'admin-device-types-new', component: DeviceTypeCreateView, meta: { requiresAdmin: true } },
]

// C — Loại thiết bị & mượn / trả.
import DeviceTypesListView from '@/views/admin/DeviceTypesListView.vue'
import DeviceTypeCreateView from '@/views/admin/DeviceTypeCreateView.vue'
import DeviceTypeEditView from '@/views/admin/DeviceTypeEditView.vue'
import UserDevicesListView from '@/views/user/UserDevicesListView.vue'
import BorrowDeviceView from '@/views/user/BorrowDeviceView.vue'
import ReturnDeviceView from '@/views/user/ReturnDeviceView.vue'

export default [
  { path: '/admin/device-types', name: 'admin-device-types', component: DeviceTypesListView, meta: { requiresAdmin: true } },
  { path: '/admin/device-types/new', name: 'admin-device-types-new', component: DeviceTypeCreateView, meta: { requiresAdmin: true } },
  { path: '/admin/device-types/:id/edit', name: 'admin-device-types-edit', component: DeviceTypeEditView, meta: { requiresAdmin: true } },
  { path: '/user/devices', name: 'user-devices', component: UserDevicesListView, meta: { requiresUser: true } },
  { path: '/user/devices/:id/borrow', name: 'user-devices-borrow', component: BorrowDeviceView, meta: { requiresUser: true } },
  { path: '/user/devices/:id/return', name: 'user-devices-return', component: ReturnDeviceView, meta: { requiresUser: true } },
]

// B — Phòng học, thiết bị & lịch sử (admin).
// No2–4 dùng chung controller final-api/app/controller/classrooms.php.
// No8–10 dùng chung controller final-api/app/controller/devices.php.
// No11 dùng controller final-api/app/controller/history.php.
export default [
  {
    path: '/admin/classrooms',
    name: 'classrooms',
    component: () => import('@/views/classrooms/ClassroomListView.vue'),
    meta: { requiresAdmin: true },
  },
  {
    path: '/admin/classrooms/new',
    name: 'classroom-create',
    component: () => import('@/views/classrooms/ClassroomFormView.vue'),
    props: { mode: 'create', id: null },
    meta: { requiresAdmin: true },
  },
  {
    path: '/admin/classrooms/:id(\\d+)/edit',
    name: 'classroom-edit',
    component: () => import('@/views/classrooms/ClassroomFormView.vue'),
    props: (route) => ({ mode: 'edit', id: Number(route.params.id) }),
    meta: { requiresAdmin: true },
  },

  // No8–No10: Thiết bị
  {
    path: '/admin/devices',
    name: 'devices',
    component: () => import('@/views/devices/DeviceListView.vue'),
    meta: { requiresAdmin: true },
  },
  {
    path: '/admin/devices/new',
    name: 'device-create',
    component: () => import('@/views/devices/DeviceFormView.vue'),
    props: { mode: 'create', id: null },
    meta: { requiresAdmin: true },
  },
  {
    path: '/admin/devices/:id(\\d+)/edit',
    name: 'device-edit',
    component: () => import('@/views/devices/DeviceFormView.vue'),
    props: (route) => ({ mode: 'edit', id: Number(route.params.id) }),
    meta: { requiresAdmin: true },
  },

  // No11: Lịch sử mượn
  {
    path: '/admin/history',
    name: 'borrow-history',
    component: () => import('@/views/history/BorrowHistoryView.vue'),
    meta: { requiresAdmin: true },
  },
]

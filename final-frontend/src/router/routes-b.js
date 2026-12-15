// B — Phòng học, thiết bị & lịch sử (admin).
// No2–4 dùng chung controller final-api/app/controller/classrooms.php.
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

  // Dự kiến (T4): /admin/devices, /admin/devices/new, /admin/devices/:id/edit,
  //                /admin/history
]

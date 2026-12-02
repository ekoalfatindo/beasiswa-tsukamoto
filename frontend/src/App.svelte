<script>
  import { onMount } from 'svelte'
  import { setUnauthorizedHandler } from './lib/api/client.js'
  import { router } from './lib/router.svelte.js'
  import { resolveRoute } from './lib/routes.js'
  import { auth } from './lib/stores/auth.svelte.js'
  import { toast } from './lib/stores/toast.svelte.js'
  import AppShell from './lib/components/layout/AppShell.svelte'
  import BootScreen from './lib/components/ui/BootScreen.svelte'
  import ToastHost from './lib/components/ui/ToastHost.svelte'
  import BacaDulu from './lib/pages/BacaDulu.svelte'
  import ChangePassword from './lib/pages/ChangePassword.svelte'
  import Dashboard from './lib/pages/Dashboard.svelte'
  import Forbidden from './lib/pages/Forbidden.svelte'
  import ForgotPassword from './lib/pages/ForgotPassword.svelte'
  import Login from './lib/pages/Login.svelte'
  import MahasiswaForm from './lib/pages/MahasiswaForm.svelte'
  import MahasiswaList from './lib/pages/MahasiswaList.svelte'
  import NotFound from './lib/pages/NotFound.svelte'
  import ResetAnalysis from './lib/pages/ResetAnalysis.svelte'
  import ResetPassword from './lib/pages/ResetPassword.svelte'
  import ResetPasswordAdmin from './lib/pages/ResetPasswordAdmin.svelte'
  import Roles from './lib/pages/Roles.svelte'
  import Scores from './lib/pages/Scores.svelte'
  import ApplyForm from './lib/pages/dss/ApplyForm.svelte'
  import SchemeDetail from './lib/pages/dss/SchemeDetail.svelte'
  import Schemes from './lib/pages/dss/Schemes.svelte'
  import StudentScholarships from './lib/pages/dss/StudentScholarships.svelte'
  import Users from './lib/pages/Users.svelte'

  const route = $derived(resolveRoute(router.path))
  const allowed = $derived(!route.permission || auth.can(route.permission))

  // Halaman autentikasi dapat diakses tanpa login (termasuk saat memakai
  // tautan reset kata sandi dari email).
  const publicAuthRoutes = ['login', 'forgot-password', 'reset-password']
  const isAuthPage = $derived(publicAuthRoutes.includes(route.name))

  // Akun dengan kata sandi default wajib mengganti kata sandi sebelum dapat
  // mengakses halaman lain. Backend juga memblokir endpoint (403) sehingga
  // aturan ini tidak dapat dilewati hanya dengan mengubah URL.
  const mustChangePassword = $derived(Boolean(auth.user?.must_change_password))

  onMount(() => {
    setUnauthorizedHandler(() => {
      const wasAuthenticated = Boolean(auth.token || auth.user)
      auth.clear()
      router.replace('/login')

      if (wasAuthenticated) {
        toast.error('Sesi Anda telah berakhir. Silakan masuk kembali.', 'Sesi berakhir')
      }
    })

    auth.bootstrap()
  })

  $effect(() => {
    if (!auth.ready) return

    if (!auth.isAuthenticated && !isAuthPage) {
      router.replace('/login')
    } else if (auth.isAuthenticated && isAuthPage && route.name !== 'reset-password') {
      // Halaman reset tetap dapat dibuka meski sedang login agar tautan dari
      // email tidak membuang token reset.
      router.replace('/')
    } else if (auth.isAuthenticated && mustChangePassword && route.name !== 'change-password') {
      router.replace('/ubah-password')
    }
  })

  $effect(() => {
    document.title = `${route.title ?? 'e-Beasiswa'} · e-Beasiswa Tsukamoto`
  })
</script>

{#if !auth.ready}
  <BootScreen />
{:else if !auth.isAuthenticated}
  {#if route.name === 'forgot-password'}
    <ForgotPassword />
  {:else if route.name === 'reset-password'}
    <ResetPassword />
  {:else}
    <Login />
  {/if}
{:else if route.name === 'reset-password'}
  <ResetPassword />
{:else if isAuthPage}
  <BootScreen />
{:else}
  <AppShell {route}>
    {#if route.name === 'not-found'}
      <NotFound />
    {:else if !allowed}
      <Forbidden permission />
    {:else if route.name === 'dashboard'}
      <Dashboard />
    {:else if route.name === 'baca-dulu'}
      <BacaDulu />
    {:else if route.name === 'change-password'}
      <ChangePassword />
    {:else if route.name === 'mahasiswa'}
      <MahasiswaList />
    {:else if route.name === 'mahasiswa-create'}
      <MahasiswaForm mode="create" />
    {:else if route.name === 'mahasiswa-edit'}
      {#key route.params.id}
        <MahasiswaForm mode="edit" id={route.params.id} />
      {/key}
    {:else if route.name === 'scores'}
      <Scores />
    {:else if route.name === 'users'}
      <Users />
    {:else if route.name === 'roles'}
      <Roles />
    {:else if route.name === 'reset-analysis'}
      <ResetAnalysis />
    {:else if route.name === 'reset-password-admin'}
      <ResetPasswordAdmin />
    {:else if route.name === 'schemes'}
      <Schemes />
    {:else if route.name === 'scheme-detail'}
      {#key route.params.id}
        <SchemeDetail id={route.params.id} />
      {/key}
    {:else if route.name === 'student-scholarships'}
      <StudentScholarships />
    {:else if route.name === 'apply'}
      {#key route.params.id}
        <ApplyForm id={route.params.id} />
      {/key}
    {/if}
  </AppShell>
{/if}

<ToastHost />
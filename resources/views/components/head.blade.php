@props(['scripts' => []])
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', config('app.name', 'CaféPos'))</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%23F5B82E'/%3E%3Cpath d='M7 11h15v8a6 6 0 0 1-6 6h-3a6 6 0 0 1-6-6z' fill='%230B382C'/%3E%3Cpath d='M22 13h1.5a3.5 3.5 0 0 1 0 7H22' fill='none' stroke='%230B382C' stroke-width='2.2'/%3E%3C/svg%3E">
<script>
    (() => { const s = localStorage.getItem('darkMode'); if (s === 'true' || (s === null && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark'); })();
</script>
@vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $scripts))

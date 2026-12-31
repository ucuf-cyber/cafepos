@php
    $role = auth()->user()->role ?? null;
    $links = [];
    if (in_array($role, ['kasir', 'admin'])) $links[] = ['kasir.dashboard', 'kasir.*', 'receipt-text', 'Kasir', 'nav-kasir'];
    if ($role === 'admin') array_push($links,
        ['admin.dashboard', 'admin.dashboard', 'layout-dashboard', 'Ringkasan', 'nav-admin'],
        ['admin.menu.index', 'admin.menu.*', 'utensils', 'Menu', 'nav-menu'],
        ['admin.categories.index', 'admin.categories.*', 'tags', 'Kategori', 'nav-cat'],
        ['admin.stock.index', 'admin.stock.*', 'package', 'Stok', 'nav-stock'],
        ['admin.tables.index', 'admin.tables.*', 'armchair', 'Meja & QR', 'nav-tables'],
        ['admin.users.index', 'admin.users.*', 'users', 'Pengguna', 'nav-users'],
        ['admin.settings.payment', 'admin.settings.*', 'wallet', 'Pembayaran', 'nav-settings'],
    );
    if ($role === 'owner') array_push($links,
        ['owner.dashboard', 'owner.dashboard', 'chart-line', 'Keuangan', 'nav-owner'],
        ['owner.stock', 'owner.stock', 'boxes', 'Stok', 'nav-owner-stock'],
    );
@endphp
@foreach($links as [$route, $pattern, $icon, $label, $testid])
    <a href="{{ route($route) }}" class="nav-link" @if(request()->routeIs($pattern)) aria-current="page" @endif data-testid="{{ $testid }}"><x-icon :name="$icon" />{{ $label }}</a>
@endforeach

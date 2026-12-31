<!DOCTYPE html>
<html lang="id">
<head>
    <x-head :scripts="array_filter(explode(',', trim($__env->yieldPushContent('modules'))))" />
    @stack('head')
</head>
<body>
@yield('content')
@include('layouts._flash')
@stack('scripts')
</body>
</html>

@section('title', $title)
<!DOCTYPE html>
<html lang="id">
<head><x-head /></head>
<body class="grid place-items-center px-6 text-center">
    <div class="max-w-sm">
        <x-icon :name="$icon" class="!w-16 !h-16 mx-auto mb-5 text-brand" style="stroke-width:1.4" />
        <h1 class="text-3xl font-bold">{{ $title }}</h1>
        <p class="text-muted mt-2">{{ $text }}</p>
        @if($home ?? true)<a href="{{ url('/') }}" class="btn-primary mt-6"><x-icon name="arrow-left" />Ke halaman utama</a>@endif
    </div>
</body>
</html>

@props(['name'])
{{ \App\Support\Icon::svg($name, $attributes->merge(['class' => 'icon i-' . $name])->toHtml()) }}
